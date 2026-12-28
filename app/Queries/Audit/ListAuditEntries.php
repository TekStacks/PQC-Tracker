<?php

namespace App\Queries\Audit;

use App\Models\AuditEntry;
use App\Models\Item;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The audit entries the filter asks for, newest first, with the records they are about.
 */
class ListAuditEntries
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @return Collection<int, AuditEntry>
     *
     * @throws AuthorizationException without audit.view
     */
    public function handle(Actor $actor, AuditFilter $filter = new AuditFilter): Collection
    {
        return $this->query($actor, $filter)->get();
    }

    /**
     * One page of the entries, for the Audit log page.
     *
     * @return LengthAwarePaginator<int, AuditEntry>
     *
     * @throws AuthorizationException without audit.view
     */
    public function page(Actor $actor, AuditFilter $filter, int $perPage): LengthAwarePaginator
    {
        return $this->query($actor, $filter)->paginate($perPage);
    }

    /**
     * @return Builder<AuditEntry>
     *
     * @throws AuthorizationException without audit.view
     */
    private function query(Actor $actor, AuditFilter $filter): Builder
    {
        $this->ensurePermitted($this->permission->allows($actor, 'audit.view'));

        return AuditEntry::query()
            ->with('subject')
            ->when($filter->user !== null, fn (Builder $query) => $query->where('causer_id', $filter->user))
            ->when($filter->item !== null, fn (Builder $query) => $query
                ->where('subject_type', (new Item)->getMorphClass())
                ->where('subject_id', $filter->item))
            ->when($filter->action !== null, fn (Builder $query) => $query->where('event', $filter->action))
            ->when($filter->from !== null, fn (Builder $query) => $query->where('created_at', '>=', CarbonImmutable::parse($filter->from)->startOfDay()))
            ->when($filter->to !== null, fn (Builder $query) => $query->where('created_at', '<', CarbonImmutable::parse($filter->to)->addDay()->startOfDay()))
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }
}
