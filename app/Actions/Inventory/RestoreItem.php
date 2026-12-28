<?php

namespace App\Actions\Inventory;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Exceptions\ActionRefused;
use App\Models\Item;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Restores a retired item, unless another active item now has its host and port.
 */
class RestoreItem extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @return bool whether it changed; an active item writes nothing
     *
     * @throws AuthorizationException without items.edit
     * @throws ActionRefused when another active item has the host and port
     */
    public function handle(Actor $actor, Item $item): bool
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'items.edit'));

        return $this->transaction(function () use ($actor, $item): bool {
            $item->refresh();

            if ($item->retired_at === null) {
                return false;
            }

            KeepsHostPortUnique::check($item->host, $item->port, $item);

            $item->forceFill(['retired_at' => null, 'version' => $item->version + 1])->save();
            $this->record($actor, $item, 'item.restored', "Restored {$item->label()}");

            return true;
        });
    }
}
