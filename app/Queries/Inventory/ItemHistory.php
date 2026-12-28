<?php

namespace App\Queries\Inventory;

use App\Models\AuditEntry;
use App\Models\Item;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;

/**
 * Every audit entry about one item, newest first.
 */
class ItemHistory
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @return Collection<int, AuditEntry>
     *
     * @throws AuthorizationException without items.view
     */
    public function handle(Actor $actor, Item $item): Collection
    {
        $this->ensurePermitted($this->permission->allows($actor, 'items.view'));

        return AuditEntry::query()
            ->whereMorphedTo('subject', $item)
            ->orderByDesc('id')
            ->get();
    }
}
