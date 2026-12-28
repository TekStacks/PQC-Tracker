<?php

namespace App\Queries\Inventory;

use App\Enums\Priority;
use App\Enums\RemediationStatus;
use App\Models\Item;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The items the filter asks for, with their vendors, in the filter's sort and then by system name, else host. Retired
 * items are left out unless the filter asks for them.
 */
class ListItems
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @return Collection<int, Item>
     *
     * @throws AuthorizationException without items.view
     */
    public function handle(Actor $actor, ItemFilter $filter = new ItemFilter): Collection
    {
        $this->ensurePermitted($this->permission->allows($actor, 'items.view'));

        $today = today()->toDateString();

        return Item::query()
            ->with('vendor')
            ->when($filter->retired === null, fn (Builder $query) => $query->whereNull('retired_at'))
            ->when($filter->retired === 'only', fn (Builder $query) => $query->whereNotNull('retired_at'))
            ->when($filter->vendor !== null, fn (Builder $query) => $query->where('vendor_id', $filter->vendor))
            ->when($filter->priority !== null, fn (Builder $query) => $query->where('priority', $filter->priority))
            ->when($filter->status !== null, fn (Builder $query) => $query->where('remediation_status', $filter->status))
            ->when($filter->keyType !== null, fn (Builder $query) => $query->where('cert_key_type', $filter->keyType))
            ->when($filter->pqHybrid === true, fn (Builder $query) => $query->whereRaw("substr(pq_hybrid, 1, 3) = 'Yes'"))
            ->when($filter->pqHybrid === false, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereNull('pq_hybrid')
                ->orWhereRaw("substr(pq_hybrid, 1, 3) <> 'Yes'")))
            ->when($filter->expiry === 'expired', fn (Builder $query) => $query->whereDate('cert_expires_on', '<', $today))
            ->when($filter->expiry !== null && $filter->expiry !== 'expired', fn (Builder $query) => $query
                ->whereDate('cert_expires_on', '>=', $today)
                ->whereDate('cert_expires_on', '<=', today()->addDays((int) $filter->expiry)->toDateString()))
            ->when($filter->overdue, fn (Builder $query) => $query
                ->whereDate('target_date', '<', $today)
                ->whereNotIn('remediation_status', [RemediationStatus::Done, RemediationStatus::RiskAccepted]))
            ->when($filter->search !== null, fn (Builder $query) => $query->where(function (Builder $query) use ($filter): void {
                $term = '%'.addcslashes((string) $filter->search, '\\%_').'%';

                foreach (['system_name', 'host', 'cert_subject', 'cert_sans'] as $column) {
                    $query->orWhereRaw("{$column} like ? escape '\\'", [$term]);
                }
            }))
            ->when($filter->sort !== null || $filter->descending, fn (Builder $query) => $this->sort($query, $filter))
            ->orderByRaw('lower(coalesce(system_name, host))')
            ->orderBy('port')
            ->orderBy('id')
            ->get();
    }

    /**
     * Orders by the filter's column, with items that have no value last in either direction.
     *
     * @param  Builder<Item>  $query
     */
    private function sort(Builder $query, ItemFilter $filter): void
    {
        // Each expression is written here, never taken from the filter, so no input reaches the raw SQL.
        $direction = $filter->descending ? 'desc' : 'asc';
        $column = match ($filter->sort) {
            'host' => 'host',
            'vendor' => '(select lower(name) from vendors where vendors.id = items.vendor_id)',
            'priority' => $this->rank('priority', Priority::cases()),
            'status' => $this->rank('remediation_status', RemediationStatus::cases()),
            'pq_hybrid' => 'lower(pq_hybrid)',
            'key_type' => 'lower(cert_key_type)',
            'expiry' => 'cert_expires_on',
            'target_date' => 'target_date',
            default => 'lower(coalesce(system_name, host))',
        };

        $query->orderByRaw("{$column} is null")->orderByRaw("{$column} {$direction}");
    }

    /**
     * An expression giving each enum value its position among the cases.
     *
     * @param  array<int, Priority|RemediationStatus>  $cases
     */
    private function rank(string $column, array $cases): string
    {
        $whens = collect($cases)->map(fn (Priority|RemediationStatus $case, int $rank): string => "when '{$case->value}' then {$rank}")->implode(' ');

        return "(case {$column} {$whens} end)";
    }
}
