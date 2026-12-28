<?php

namespace App\Queries\Inventory;

use App\Models\Vendor;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The vendors by name, each with its count of active items under `active_items_count`. Lists the active vendors, or
 * only the flagged ones, or only the retired ones.
 */
class ListVendors
{
    use ChecksPermission;

    public const string FLAGGED = 'check';

    public const string RETIRED = 'retired';

    public function __construct(private Permission $permission) {}

    /**
     * @param  string|null  $filter  FLAGGED, RETIRED, or null for every active vendor
     * @return Collection<int, Vendor>
     *
     * @throws AuthorizationException without vendors.view
     */
    public function handle(Actor $actor, ?string $filter = null): Collection
    {
        $this->ensurePermitted($this->permission->allows($actor, 'vendors.view'));

        return Vendor::query()
            ->withCount(['items as active_items_count' => fn (Builder $query) => $query->whereNull('retired_at')])
            ->when($filter === self::RETIRED, fn (Builder $query) => $query->whereNotNull('retired_at'), fn (Builder $query) => $query->whereNull('retired_at'))
            ->when($filter === self::FLAGGED, fn (Builder $query) => $query->where('needs_check', true))
            ->orderBy('name')
            ->get();
    }
}
