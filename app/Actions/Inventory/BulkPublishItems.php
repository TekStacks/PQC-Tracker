<?php

namespace App\Actions\Inventory;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\Item;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Publishes or unpublishes many items at once, all or nothing, with an audit entry per item changed. Items already in
 * that state are left alone.
 */
class BulkPublishItems extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission, private PublishItem $publish) {}

    /**
     * @param  array<int, mixed>  $ids  the selected items' ids
     * @param  bool  $published  true to publish, false to unpublish
     * @return int how many items changed
     *
     * @throws AuthorizationException without items.publish
     */
    public function handle(Actor $actor, array $ids, bool $published): int
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'items.publish'));

        return $this->transaction(fn (): int => Item::query()->whereKey(SelectedItems::ids($ids))->orderBy('id')->get()
            ->filter(fn (Item $item): bool => $this->publish->handle($actor, $item, $published))
            ->count());
    }
}
