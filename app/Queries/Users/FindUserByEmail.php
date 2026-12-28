<?php

namespace App\Queries\Users;

use App\Models\User;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;

/**
 * One user by email, whatever its letter case or surrounding spaces.
 */
class FindUserByEmail
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without users.view
     * @throws ModelNotFoundException when no user has the email
     */
    public function handle(Actor $actor, string $email): User
    {
        $this->ensurePermitted($this->permission->allows($actor, 'users.view'));

        return User::query()->whereRaw('lower(email) = ?', [Str::lower(trim($email))])->firstOrFail();
    }
}
