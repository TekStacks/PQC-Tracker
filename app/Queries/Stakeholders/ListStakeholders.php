<?php

namespace App\Queries\Stakeholders;

use App\Models\Stakeholder;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;

/**
 * The active stakeholders, or only the deactivated ones, by name, each with how many items and vendors they are
 * assigned to.
 */
class ListStakeholders
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @return Collection<int, Stakeholder>
     *
     * @throws AuthorizationException without stakeholders.view
     */
    public function handle(Actor $actor, bool $deactivated = false): Collection
    {
        $this->ensurePermitted($this->permission->allows($actor, 'stakeholders.view'));

        return Stakeholder::query()
            ->when($deactivated, fn ($query) => $query->whereNotNull('deactivated_at'), fn ($query) => $query->whereNull('deactivated_at'))
            ->withCount(['items', 'vendors'])
            ->orderByRaw('lower(name)')
            ->orderBy('email')
            ->get();
    }
}
