<?php

namespace App\Actions\Inventory;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\Item;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Publishes an item, so the published view lists it while it is not retired, or unpublishes it. The view reads the
 * item as it is, so nothing is copied.
 */
class PublishItem extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @param  bool  $published  true to publish, false to unpublish
     * @return bool whether it changed; an item already in that state writes nothing
     *
     * @throws AuthorizationException without items.publish
     */
    public function handle(Actor $actor, Item $item, bool $published): bool
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'items.publish'));

        return $this->transaction(function () use ($actor, $item, $published): bool {
            $item->refresh();

            if ($item->published === $published) {
                return false;
            }

            $item->forceFill(['published' => $published, 'published_at' => $published ? now() : null])->save();
            $this->record($actor, $item, $published ? 'item.published' : 'item.unpublished',
                ($published ? 'Published ' : 'Unpublished ').$item->label(),
                ['published' => ! $published], ['published' => $published]);

            return true;
        });
    }
}
