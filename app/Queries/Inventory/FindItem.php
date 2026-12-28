<?php

namespace App\Queries\Inventory;

use App\Models\Item;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * One item by id, with its vendor, retired or not.
 */
class FindItem
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without items.view
     * @throws ModelNotFoundException when no item has the id
     */
    public function handle(Actor $actor, int $id): Item
    {
        $this->ensurePermitted($this->permission->allows($actor, 'items.view'));

        return Item::query()->with('vendor')->findOrFail($id);
    }
}
