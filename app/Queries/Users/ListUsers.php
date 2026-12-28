<?php

namespace App\Queries\Users;

use App\Models\User;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Everyone with access, by name, or those whose name or email contains the search.
 */
class ListUsers
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @param  string  $search  part of a name or email; blank lists everyone
     * @return Collection<int, User>
     *
     * @throws AuthorizationException without users.view
     */
    public function handle(Actor $actor, string $search = ''): Collection
    {
        $this->ensurePermitted($this->permission->allows($actor, 'users.view'));

        $search = trim($search);

        return User::query()
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->orderBy('name')
            ->get();
    }
}
