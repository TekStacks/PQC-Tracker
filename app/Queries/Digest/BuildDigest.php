<?php

namespace App\Queries\Digest;

use App\Enums\QuestionnaireStatus;
use App\Enums\RemediationStatus;
use App\Models\AuditEntry;
use App\Models\Item;
use App\Models\Questionnaire;
use App\Models\Stakeholder;
use App\Models\Vendor;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\Digest\Digest;
use App\Support\ItemValues;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Builds a stakeholder's digest from the audit log for a period: the counted changes on the items assigned to them
 * and to their vendors, unpublished ones included, their vendors' round status changes and new files, and their own
 * assignments added or removed. Fields are let in by name, so nothing else reaches the mail.
 * Technical fields are named without their values, and no host, port, subject, issuer or SAN is ever shown.
 */
class BuildDigest
{
    use ChecksPermission;

    /** Item fields shown with their old and new values, by the name the mail gives them. */
    private const array VALUE_FIELDS = [
        'priority' => 'Priority',
        'remediation_status' => 'Remediation status',
        'target_date' => 'Target date',
        'owner' => 'Owner',
        'vendor' => 'Vendor',
        'cert_expires_on' => 'Certificate expiry',
        'pq_hybrid' => 'PQ hybrid',
    ];

    /** Item fields named as changed, never with their values. */
    private const array NAMED_FIELDS = [
        'tls_version' => 'TLS version',
        'cipher_suite' => 'Cipher suite',
        'kex_group' => 'Key exchange group',
        'cert_key_type' => 'Certificate key type',
        'cert_key_bits' => 'Certificate key size',
        'cert_sig_alg' => 'Signature algorithm',
    ];

    public function __construct(private Permission $permission) {}

    /**
     * @param  CarbonImmutable  $from  the start of the period, inclusive
     * @param  CarbonImmutable  $until  the end of the period, exclusive
     *
     * @throws AuthorizationException without stakeholders.edit
     */
    public function handle(Actor $actor, Stakeholder $stakeholder, CarbonImmutable $from, CarbonImmutable $until): Digest
    {
        $this->ensurePermitted($this->permission->allows($actor, 'stakeholders.edit'));

        $vendors = $stakeholder->vendors()->whereNull('retired_at')->get()->keyBy('id');
        $items = $this->items($stakeholder, $vendors->keys()->all());
        $rounds = Questionnaire::query()->whereIn('vendor_id', $vendors->keys())->pluck('id');

        $entries = AuditEntry::query()
            ->with('subject')
            ->where('created_at', '>=', $from->utc())
            ->where('created_at', '<', $until->utc())
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $query) => $query->where('subject_type', (new Item)->getMorphClass())->whereIn('subject_id', $items->keys()))
                ->orWhere(fn (Builder $query) => $query->where('subject_type', (new Questionnaire)->getMorphClass())->whereIn('subject_id', $rounds)
                    ->whereIn('event', ['questionnaire.created', 'questionnaire.updated', 'attachment.added']))
                ->orWhereIn('event', ['stakeholder.assigned', 'stakeholder.unassigned']))
            ->orderBy('id')
            ->get();

        $changes = [];
        foreach ($entries as $entry) {
            [$subject, $lines] = match (true) {
                str_starts_with($entry->event, 'stakeholder.') => [$entry->subject, $this->assignmentLines($entry, $stakeholder)],
                $entry->subject instanceof Questionnaire => [$entry->subject->vendor, $this->roundLines($entry, $entry->subject)],
                default => [$entry->subject, $this->itemLines($entry)],
            };
            if ($lines === [] || ! ($subject instanceof Item || $subject instanceof Vendor)) {
                continue;
            }

            $key = $subject instanceof Item ? "item:{$subject->id}" : "vendor:{$subject->id}";
            $changes[$key] ??= $subject instanceof Item
                ? ['label' => $this->itemLabel($subject), 'url' => route('items.show', $subject->id), 'lines' => []]
                : ['label' => $subject->name, 'url' => route('vendors.show', $subject->id), 'lines' => []];
            array_push($changes[$key]['lines'], ...$lines);
        }

        return new Digest($from, $this->sorted($changes), $this->comingUp($items, $vendors));
    }

    /**
     * What is coming up from today: certificates expiring within the window or expired, target dates within the window
     * or missed unless Done or Risk accepted, and rounds overdue until received or Closed. Retired items are left out.
     *
     * @param  Collection<int, Item>  $items
     * @param  Collection<int, Vendor>  $vendors
     * @return list<array{label: string, url: string, line: string}>
     */
    private function comingUp(Collection $items, Collection $vendors): array
    {
        $today = CarbonImmutable::now(config('alerts.timezone'))->startOfDay();
        $certificates = $today->addDays((int) config('alerts.digest.certificate_expiry_days'))->toDateString();
        $targets = $today->addDays((int) config('alerts.digest.target_date_days'))->toDateString();
        $lines = [];

        foreach ($items->whereNull('retired_at')->sortBy(fn (Item $item): string => mb_strtolower($this->itemLabel($item))) as $item) {
            $soon = fn (string $line): array => ['label' => $this->itemLabel($item), 'url' => route('items.show', $item->id), 'line' => $line];
            $expiry = $item->cert_expires_on?->toDateString();
            if ($expiry !== null && $expiry <= $certificates) {
                $lines[] = $soon(($expiry < $today->toDateString() ? 'certificate expired on ' : 'certificate expires on ').ItemValues::format('cert_expires_on', $expiry));
            }

            $target = $item->target_date?->toDateString();
            if ($target !== null && $target <= $targets && ! in_array($item->remediation_status, [RemediationStatus::Done, RemediationStatus::RiskAccepted], true)) {
                $lines[] = $soon(($target < $today->toDateString() ? 'target date missed on ' : 'target date is ').ItemValues::format('target_date', $target));
            }
        }

        $overdue = Questionnaire::query()
            ->whereIn('vendor_id', $vendors->keys())
            ->whereNull('received_on')
            ->where('status', '!=', QuestionnaireStatus::Closed)
            ->where('due_on', '<', $today->toDateString())
            ->orderBy('due_on')
            ->get();
        foreach ($overdue as $round) {
            $vendor = $vendors[$round->vendor_id];
            $lines[] = ['label' => $vendor->name, 'url' => route('vendors.show', $vendor->id),
                'line' => "questionnaire {$round->round_label} overdue since ".$round->due_on->format('M j, Y')];
        }

        return $lines;
    }

    /**
     * The stakeholder's digest for the current month so far, as a preview or test send shows it.
     *
     * @throws AuthorizationException without stakeholders.edit
     */
    public function currentMonth(Actor $actor, Stakeholder $stakeholder): Digest
    {
        $now = CarbonImmutable::now(config('alerts.timezone'));

        return $this->handle($actor, $stakeholder, $now->startOfMonth(), $now->addSecond());
    }

    /**
     * What an assignment entry says when it added or removed this stakeholder, matched on their id, or on their name
     * for an entry that records no id.
     *
     * @return list<string>
     */
    private function assignmentLines(AuditEntry $entry, Stakeholder $stakeholder): array
    {
        $recorded = ($entry->event === 'stakeholder.assigned' ? $entry->attributes : $entry->old) ?? [];
        $matches = array_key_exists('stakeholder_id', $recorded)
            ? $recorded['stakeholder_id'] === $stakeholder->id
            : ($recorded['stakeholder'] ?? null) === $stakeholder->name;

        if (! $matches) {
            return [];
        }

        return [$entry->event === 'stakeholder.assigned' ? 'You were assigned' : 'You were removed'];
    }

    /**
     * What an entry on a questionnaire round says: its status change, a round added past Not sent as a change from Not
     * sent, or the file attached; nothing for other edits.
     *
     * @return list<string>
     */
    private function roundLines(AuditEntry $entry, Questionnaire $round): array
    {
        if ($entry->event === 'attachment.added') {
            return ["Questionnaire {$round->round_label}: {$entry->attributes['file_name']} attached"];
        }

        $before = $entry->event === 'questionnaire.created' ? QuestionnaireStatus::NotSent->value : ($entry->old['status'] ?? null);
        $after = $entry->attributes['status'] ?? null;
        if ($after === null || $after === $before) {
            return [];
        }

        return ["Questionnaire {$round->round_label} status: {$this->status($before)} to {$this->status($after)}"];
    }

    /**
     * A round's status by its label; none when blank.
     */
    private function status(mixed $value): string
    {
        return QuestionnaireStatus::tryFrom((string) $value)?->label() ?? 'none';
    }

    /**
     * The items assigned to the stakeholder, directly or through one of their vendors, by id.
     *
     * @param  list<int>  $vendors  the ids of their vendors that are not retired
     * @return Collection<int, Item>
     */
    private function items(Stakeholder $stakeholder, array $vendors): Collection
    {
        return Item::query()
            ->whereIn('id', $stakeholder->items()->pluck('items.id'))
            ->orWhereIn('vendor_id', $vendors)
            ->get()
            ->keyBy('id');
    }

    /**
     * What one audit entry on an item says in the digest; nothing when it changed no counted field.
     *
     * @return list<string>
     */
    private function itemLines(AuditEntry $entry): array
    {
        $old = $entry->old ?? [];
        $new = $entry->attributes ?? [];

        if ($entry->event === 'item.created' || (in_array($entry->event, ['item.imported', 'finding.accepted'], true) && $old === [])) {
            return ['Created'];
        }

        $named = ['item.retired' => 'Retired', 'item.published' => 'Published', 'item.unpublished' => 'Unpublished'];
        if (isset($named[$entry->event])) {
            return [$named[$entry->event]];
        }

        if (! in_array($entry->event, ['item.updated', 'item.imported', 'finding.accepted'], true)) {
            return [];
        }

        $lines = [];
        foreach (self::VALUE_FIELDS as $field => $name) {
            if (! array_key_exists($field, $new)) {
                continue;
            }

            [$before, $after] = [$this->value($field, $old[$field] ?? null), $this->value($field, $new[$field])];
            if ($before !== $after) {
                $lines[] = "{$name}: {$before} to {$after}";
            }
        }
        foreach (self::NAMED_FIELDS as $field => $name) {
            if (array_key_exists($field, $new)) {
                $lines[] = "{$name} changed";
            }
        }

        return $lines;
    }

    /**
     * A value as the digest shows it: PQ hybrid as Yes, No or Not tested only, and a blank as none.
     */
    private function value(string $field, mixed $value): string
    {
        if ($field === 'pq_hybrid') {
            return match (true) {
                $value === null || $value === '' || str_starts_with((string) $value, 'Not tested') => 'Not tested',
                str_starts_with((string) $value, 'Yes') => 'Yes',
                default => 'No',
            };
        }

        $shown = ItemValues::format($field, $value);

        return $shown === '' ? 'none' : $shown;
    }

    /**
     * What the digest calls an item: its system name, else its number. Never a host.
     */
    private function itemLabel(Item $item): string
    {
        return $item->system_name ?? "Item #{$item->id}";
    }

    /**
     * The entries in label order.
     *
     * @param  array<string, array{label: string, url: string, lines: list<string>}>  $changes
     * @return list<array{label: string, url: string, lines: list<string>}>
     */
    private function sorted(array $changes): array
    {
        return collect($changes)->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)->values()->all();
    }
}
