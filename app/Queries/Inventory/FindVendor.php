<?php

namespace App\Queries\Inventory;

use App\Models\Vendor;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * One vendor by id, retired or not, with its active items by system name, else host.
 */
class FindVendor
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without vendors.view
     * @throws ModelNotFoundException when no vendor has the id
     */
    public function handle(Actor $actor, int $id): Vendor
    {
        $this->ensurePermitted($this->permission->allows($actor, 'vendors.view'));

        return Vendor::query()
            ->with(['items' => fn ($query) => $query
                ->whereNull('retired_at')
                ->orderByRaw('lower(coalesce(system_name, host))')
                ->orderBy('port')])
            ->findOrFail($id);
    }
}
