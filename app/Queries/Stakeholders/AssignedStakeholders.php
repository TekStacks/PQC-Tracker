<?php

namespace App\Queries\Stakeholders;

use App\Models\Item;
use App\Models\Stakeholder;
use App\Models\Vendor;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;

/**
 * The stakeholders assigned to an item or a vendor by name, deactivated ones included.
 */
class AssignedStakeholders
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @return Collection<int, Stakeholder>
     *
     * @throws AuthorizationException without stakeholders.view
     */
    public function handle(Actor $actor, Item|Vendor $subject): Collection
    {
        $this->ensurePermitted($this->permission->allows($actor, 'stakeholders.view'));

        return $subject->stakeholders()->orderByRaw('lower(stakeholders.name)')->orderBy('stakeholders.email')->get();
    }
}
