<?php

namespace App\Queries\Findings;

use App\Models\Finding;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * One finding by id, with its item.
 */
class FindFinding
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without review_queue.view
     * @throws ModelNotFoundException when no finding has the id
     */
    public function handle(Actor $actor, int $id): Finding
    {
        $this->ensurePermitted($this->permission->allows($actor, 'review_queue.view'));

        return Finding::query()->with('item')->findOrFail($id);
    }
}
