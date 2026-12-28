<?php

namespace App\Actions\Inventory;

use App\Exceptions\ActionRefused;
use App\Models\Item;

/**
 * The rule that one host and port belongs to one active item. Call it inside the action's transaction so the check
 * matches the write.
 */
final class KeepsHostPortUnique
{
    /**
     * @param  Item|null  $ignore  the item being saved
     *
     * @throws ActionRefused when another active item has the host and port
     */
    public static function check(?string $host, int $port, ?Item $ignore = null): void
    {
        if ($host === null) {
            return;
        }

        $taken = Item::query()
            ->whereNull('retired_at')
            ->where('host', $host)
            ->where('port', $port)
            ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->getKey()))
            ->exists();

        if ($taken) {
            throw new ActionRefused("Another active item already has {$host}:{$port}.");
        }
    }
}
