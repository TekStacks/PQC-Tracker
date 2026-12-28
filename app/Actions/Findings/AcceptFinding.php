<?php

namespace App\Actions\Findings;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Actions\Inventory\KeepsHostPortUnique;
use App\Enums\FindingStatus;
use App\Exceptions\ActionRefused;
use App\Models\DismissedValue;
use App\Models\Finding;
use App\Models\Item;
use App\Models\Vendor;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\FindingRules;
use App\Support\Findings\FindingFields;
use App\Support\Findings\OfferedField;
use App\Support\ItemRules;
use App\Support\ItemValues;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Accepts the ticked fields of a pending finding into the inventory. A New finding creates an unpublished item,
 * unless it was linked to an item, which then takes the scanned host and port; any other updates its item. A vendor
 * named by no active vendor is created and flagged for checking. The fields offered are worked out against the item
 * as it is now, so only those can land. Of the offered fields left unticked, the compared scan values and the scan
 * error are remembered as dismissed.
 */
class AcceptFinding extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @param  array<string, mixed>  $data  fields: the ticked field names
     * @param  int|null  $version  the item's version when the finding was shown; null for a New finding
     * @return Item the item the finding landed on
     *
     * @throws AuthorizationException without findings.review
     * @throws ValidationException when nothing is ticked, a ticked field is not offered, or a value is invalid
     * @throws ActionRefused when the finding is no longer pending, its item was retired or moved after the scan, its
     *                       item changed since it was shown, or a New or linked finding's host and port now belong
     *                       to another active item
     */
    public function handle(Actor $actor, Finding $finding, array $data, ?int $version): Item
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'findings.review'));

        return $this->transaction(function () use ($actor, $finding, $data, $version): Item {
            $finding->refresh();

            if ($finding->status !== FindingStatus::Pending) {
                throw new ActionRefused('This finding is no longer waiting for review.');
            }

            $itemId = $finding->reviewedItemId();
            $item = $itemId === null ? null : Item::query()->findOrFail($itemId);

            if ($item !== null) {
                $this->ensureStillScanned($finding, $item);
            }

            if ($item !== null && $item->version !== $version) {
                throw new ActionRefused('Someone changed this item since the finding was shown. Check the diff and accept again.');
            }

            $offered = FindingFields::offered($finding, $item);
            $fixed = array_map(fn (OfferedField $field): string => $field->field, array_filter($offered, fn (OfferedField $field): bool => $field->fixed));
            $data['fields'] = is_array($data['fields'] ?? null) ? array_values(array_unique([...$fixed, ...$data['fields']])) : ($data['fields'] ?? null);
            $ticked = FindingRules::validate($data, array_map(fn (OfferedField $field): string => $field->field, $offered));
            $values = [];

            foreach ($offered as $field) {
                if (in_array($field->field, $ticked, true)) {
                    $values[$field->field] = $field->scanned;
                }
            }

            // Claims the finding in one statement, so of two accepts only one lands.
            $claimed = Finding::query()->whereKey($finding->getKey())->where('status', FindingStatus::Pending)->update([
                'status' => FindingStatus::Accepted,
                'reviewed_by' => $actor->person?->getKey(),
                'reviewed_at' => now(),
            ]);

            if ($claimed === 0) {
                throw new ActionRefused('This finding is no longer waiting for review.');
            }

            DismissedValue::remember($finding, array_values(array_diff(array_map(fn (OfferedField $field): string => $field->field, $offered), $ticked)));

            $source = $finding->batch->scanToken->name;
            $values = $this->placeVendor($actor, $values, $source);

            $item = $item === null
                ? $this->create($actor, $finding, $values, $source)
                : $this->update($actor, $item, $values, $source);

            $finding->forceFill(['item_id' => $item->id])->save();

            return $item;
        });
    }

    /**
     * Refuses a finding whose item was retired, or moved to another host or port, after the scan, since the scanned
     * values no longer describe it. A linked item is expected to sit elsewhere.
     *
     * @throws ActionRefused
     */
    private function ensureStillScanned(Finding $finding, Item $item): void
    {
        $again = 'so this finding cannot be accepted. The next scan queues the row again.';

        if ($item->retired_at !== null) {
            throw new ActionRefused("This item was retired after the scan, {$again}");
        }

        if ($finding->linked_item_id === null && (rtrim(mb_strtolower((string) $item->host), '.') !== $finding->host || $item->port !== $finding->port)) {
            throw new ActionRefused("This item moved to {$item->hostPort()} after the scan, {$again}");
        }
    }

    /**
     * Swaps the vendor's name for its id: the active vendor with that name, case ignored, else a new one flagged for
     * checking.
     *
     * @param  array<string, mixed>  $values  the ticked values, with the vendor by name under `vendor`
     * @return array<string, mixed> the values with the vendor under `vendor_id`
     */
    private function placeVendor(Actor $actor, array $values, string $source): array
    {
        if (! array_key_exists('vendor', $values)) {
            return $values;
        }

        $name = trim((string) $values['vendor']);
        unset($values['vendor']);

        $vendor = Vendor::query()->whereNull('retired_at')->get()
            ->first(fn (Vendor $vendor): bool => mb_strtolower(trim($vendor->name)) === mb_strtolower($name));

        if ($vendor === null) {
            $vendor = new Vendor;
            $vendor->forceFill(['name' => $name, 'needs_check' => true])->save();

            $this->record($actor, $vendor, 'vendor.created', "Created vendor {$name} by accepting a finding from {$source}", [],
                ['name' => $name, 'needs_check' => true]);
        }

        return [...$values, 'vendor_id' => $vendor->id];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function create(Actor $actor, Finding $finding, array $values, string $source): Item
    {
        $valid = ItemRules::validate(['host' => $finding->host, 'port' => $finding->port, ...$values]);

        KeepsHostPortUnique::check($valid['host'], $valid['port']);

        $item = new Item;
        $item->forceFill([...$valid, 'published' => false, 'first_seen_on' => $valid['last_scan_on'] ?? today()->toDateString()])->save();

        $this->record($actor, $item, 'finding.accepted', "Created from a finding from {$source}", [],
            array_filter($item->auditValues(), fn (mixed $value): bool => $value !== null));

        return $item;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function update(Actor $actor, Item $item, array $values, string $source): Item
    {
        $current = $item->auditValues();
        unset($current['vendor']);
        $valid = ItemRules::validate([...$current, 'vendor_id' => $item->vendor_id, ...$values], $item);

        if (array_key_exists('host', $values)) {
            KeepsHostPortUnique::check($valid['host'], $valid['port'], $item);
        }

        $before = $item->auditValues();
        $item->forceFill(array_intersect_key($valid, $values));
        $after = $item->auditValues();
        $changed = array_keys(array_filter($after, fn (mixed $value, string $field): bool => $value !== $before[$field], ARRAY_FILTER_USE_BOTH));

        // Claims the version in one statement, so a save racing this accept cannot both land.
        $claimed = Item::query()->whereKey($item->getKey())->where('version', $item->version)->update(['version' => $item->version + 1]);

        if ($claimed === 0) {
            throw new ActionRefused('Someone changed this item since the finding was shown. Check the diff and accept again.');
        }

        $item->forceFill(['version' => $item->version + 1])->save();

        $only = array_flip($changed);
        $this->record($actor, $item, 'finding.accepted', "Accepted a finding from {$source}: ".implode(', ', array_map(ItemValues::label(...), $changed)),
            array_intersect_key($before, $only), array_intersect_key($after, $only));

        return $item;
    }
}
