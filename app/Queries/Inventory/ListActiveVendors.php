<?php

namespace App\Queries\Inventory;

use App\Models\Vendor;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;

/**
 * The vendors that are not retired, by name, for picking an item's vendor.
 */
class ListActiveVendors
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @return Collection<int, Vendor>
     *
     * @throws AuthorizationException without vendors.view
     */
    public function handle(Actor $actor): Collection
    {
        $this->ensurePermitted($this->permission->allows($actor, 'vendors.view'));

        return Vendor::query()->whereNull('retired_at')->orderBy('name')->get();
    }
}
