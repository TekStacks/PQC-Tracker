<?php

namespace App\Queries\Inventory;

use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\PublishedFields;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * One published item that is not retired, with the visible fields only.
 */
class FindPublishedItem
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without published.view
     * @throws ModelNotFoundException when no published item that is not retired has the id
     */
    public function handle(Actor $actor, int $id): PublishedItem
    {
        $this->ensurePermitted($this->permission->allows($actor, 'published.view'));

        $visible = PublishedFields::visible();

        return PublishedItems::present(PublishedItems::query($visible)->whereKey($id)->firstOrFail(), $visible);
    }
}
