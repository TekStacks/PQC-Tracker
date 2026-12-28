<?php

namespace App\Queries\Users;

use App\Enums\Role;
use App\Models\User;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;

/**
 * The email addresses of every active Admin.
 */
class ActiveAdminEmails
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @return Collection<int, string>
     *
     * @throws AuthorizationException without users.view
     */
    public function handle(Actor $actor): Collection
    {
        $this->ensurePermitted($this->permission->allows($actor, 'users.view'));

        return User::query()->where('role', Role::Admin)->where('active', true)->pluck('email');
    }
}
