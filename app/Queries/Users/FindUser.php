<?php

namespace App\Queries\Users;

use App\Models\User;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * One user by id.
 */
class FindUser
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without users.view
     * @throws ModelNotFoundException when no user has the id
     */
    public function handle(Actor $actor, int $id): User
    {
        $this->ensurePermitted($this->permission->allows($actor, 'users.view'));

        return User::query()->findOrFail($id);
    }
}
