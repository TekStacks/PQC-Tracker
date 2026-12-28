<?php

namespace App\Actions\Inventory;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\Item;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Retires an item: it is kept, leaves the list unless asked for, and no longer holds its host and port. A page open on
 * the item is refused on its next save.
 */
class RetireItem extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @return bool whether it changed; an item already retired writes nothing
     *
     * @throws AuthorizationException without items.edit
     */
    public function handle(Actor $actor, Item $item): bool
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'items.edit'));

        return $this->transaction(function () use ($actor, $item): bool {
            $item->refresh();

            if ($item->retired_at !== null) {
                return false;
            }

            $item->forceFill(['retired_at' => now(), 'version' => $item->version + 1])->save();
            $this->record($actor, $item, 'item.retired', "Retired {$item->label()}");

            return true;
        });
    }
}
