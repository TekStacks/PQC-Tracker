<?php

namespace App\Queries\Inventory;

use App\Models\Item;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Every cert key type an item has, in order, for filtering the items list.
 */
class ListCertKeyTypes
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @return list<string>
     *
     * @throws AuthorizationException without items.view
     */
    public function handle(Actor $actor): array
    {
        $this->ensurePermitted($this->permission->allows($actor, 'items.view'));

        return Item::query()->whereNotNull('cert_key_type')->distinct()->orderBy('cert_key_type')->pluck('cert_key_type')->all();
    }
}
