<?php

namespace App\Queries\Inventory;

use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\PublishedFields;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * The fields the published view shows now, in the order it lists them.
 */
class ShowPublishedFields
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @return list<string>
     *
     * @throws AuthorizationException without published.view
     */
    public function handle(Actor $actor): array
    {
        $this->ensurePermitted($this->permission->allows($actor, 'published.view'));

        return PublishedFields::visible();
    }
}
