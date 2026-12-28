<?php

namespace App\Queries\Findings;

use App\Enums\FindingStatus;
use App\Models\FindingBatch;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The batches that have findings waiting for review, newest first, each with its scan token and its pending findings
 * in row order, with the items they matched, the retired item a New finding's host and port match, and the item a
 * New finding is linked to.
 */
class ListPendingFindings
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @return Collection<int, FindingBatch>
     *
     * @throws AuthorizationException without review_queue.view
     */
    public function handle(Actor $actor): Collection
    {
        $this->ensurePermitted($this->permission->allows($actor, 'review_queue.view'));

        $pending = fn (Builder|HasMany $query) => $query->where('status', FindingStatus::Pending);

        return FindingBatch::query()
            ->whereHas('findings', $pending)
            ->with(['scanToken', 'findings' => fn (HasMany $query) => $pending($query)->with(['item.vendor', 'retiredItem', 'linkedItem'])->orderBy('row')->orderBy('id')])
            ->orderByDesc('id')
            ->get();
    }
}
