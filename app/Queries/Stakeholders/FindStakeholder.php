<?php

namespace App\Queries\Stakeholders;

use App\Models\Stakeholder;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * One stakeholder by id, deactivated or not, with the items they are assigned to by system name, else host, and
 * their vendors by name.
 */
class FindStakeholder
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without stakeholders.view
     * @throws ModelNotFoundException when no stakeholder has the id
     */
    public function handle(Actor $actor, int $id): Stakeholder
    {
        $this->ensurePermitted($this->permission->allows($actor, 'stakeholders.view'));

        return Stakeholder::query()
            ->with([
                'items' => fn ($query) => $query->orderByRaw('lower(coalesce(system_name, host))')->orderBy('port'),
                'vendors' => fn ($query) => $query->orderByRaw('lower(name)'),
            ])
            ->findOrFail($id);
    }
}
