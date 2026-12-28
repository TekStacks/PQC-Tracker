<?php

namespace App\Actions\Inventory;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\Item;
use App\Queries\Inventory\ItemFilter;
use App\Queries\Inventory\ListItems;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\CsvWriter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;

/**
 * Exports the items the filter asks for as CSV: the workbook's columns in its order, then the tracking columns, ending
 * with the assigned stakeholders by name as a semicolon list. Each export is recorded with its filter.
 */
class ExportItems extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission, private ListItems $items) {}

    /**
     * @return string the CSV
     *
     * @throws AuthorizationException without inventory.export or items.view
     */
    public function handle(Actor $actor, ItemFilter $filter): string
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'inventory.export'));

        $items = $this->items->handle($actor, $filter)
            ->load(['stakeholders' => fn ($query) => $query->orderByRaw('lower(stakeholders.name)')->orderBy('stakeholders.email')]);
        $input = $filter->toArray();
        $count = $items->count();
        $sentence = "Exported {$count} ".Str::plural('item', $count).' as CSV'
            .($input === [] ? '' : ' with '.implode(', ', array_map(fn (string $key, string $value): string => "{$key}={$value}", array_keys($input), $input)));

        $this->transaction(fn () => $this->record($actor, null, 'items.exported', $sentence, [], ['kind' => 'items', 'filter' => $input, 'rows' => $count]));

        return CsvWriter::write(array_keys($this->columns()), $items->map(fn (Item $item): array => array_map(
            fn (callable $value): mixed => $value($item),
            array_values($this->columns()),
        )));
    }

    /**
     * Each column's header and how it reads its cell from an item.
     *
     * @return array<string, callable(Item): mixed>
     */
    private function columns(): array
    {
        $columns = [];

        foreach (Item::FIELDS as $field => $label) {
            $columns[$label] = match ($field) {
                'vendor_id' => fn (Item $item): ?string => $item->vendor?->name,
                'priority' => fn (Item $item): string => $item->priority->label(),
                'remediation_status' => fn (Item $item): string => $item->remediation_status->label(),
                default => fn (Item $item): mixed => $item->getAttribute($field),
            };

            if ($field === 'cert_expires_on') {
                $columns['Days to expiry'] = fn (Item $item): ?int => $item->daysToExpiry();
            }
        }

        $columns['Published'] = fn (Item $item): bool => (bool) $item->published;
        $columns['Stakeholders'] = fn (Item $item): string => $item->stakeholders->pluck('name')->implode('; ');

        return $columns;
    }
}
