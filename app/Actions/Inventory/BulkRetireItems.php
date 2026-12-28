<?php

namespace App\Actions\Inventory;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\Item;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Retires many items at once, all or nothing, with an audit entry per item retired. Items already retired are left
 * alone.
 */
class BulkRetireItems extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission, private RetireItem $retire) {}

    /**
     * @param  array<int, mixed>  $ids  the selected items' ids
     * @return int how many items were retired
     *
     * @throws AuthorizationException without items.edit
     */
    public function handle(Actor $actor, array $ids): int
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'items.edit'));

        return $this->transaction(fn (): int => Item::query()->whereKey(SelectedItems::ids($ids))->orderBy('id')->get()
            ->filter(fn (Item $item): bool => $this->retire->handle($actor, $item))
            ->count());
    }
}
