<?php

namespace App\Actions\Stakeholders;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Actions\Inventory\SelectedItems;
use App\Exceptions\ActionRefused;
use App\Models\Item;
use App\Models\Stakeholder;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Assigns a stakeholder to many items at once, or removes them, all or nothing, with an audit entry on each item
 * changed. Items already in that state are left alone.
 */
class BulkAssignStakeholder extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @param  array<int, mixed>  $ids  the selected items' ids
     * @param  bool  $assign  true to assign, false to remove
     * @return int how many items changed
     *
     * @throws AuthorizationException without stakeholders.edit
     * @throws ActionRefused when assigning a deactivated stakeholder
     */
    public function handle(Actor $actor, array $ids, Stakeholder $stakeholder, bool $assign): int
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'stakeholders.edit'));

        return $this->transaction(function () use ($actor, $ids, $stakeholder, $assign): int {
            $stakeholder->refresh();

            if ($assign && $stakeholder->deactivated_at !== null) {
                throw new ActionRefused("{$stakeholder->name} is deactivated. Restore them first.");
            }

            $count = 0;

            foreach (Item::query()->whereKey(SelectedItems::ids($ids))->orderBy('id')->get() as $item) {
                $assigned = $item->stakeholders()->whereKey($stakeholder->id)->exists();

                if ($assigned === $assign) {
                    continue;
                }

                if ($assign) {
                    $item->stakeholders()->attach($stakeholder->id);
                    $this->record($actor, $item, 'stakeholder.assigned', "Assigned {$stakeholder->name} to {$item->label()}", [], ['stakeholder' => $stakeholder->name, 'stakeholder_id' => $stakeholder->id]);
                } else {
                    $item->stakeholders()->detach($stakeholder->id);
                    $this->record($actor, $item, 'stakeholder.unassigned', "Removed {$stakeholder->name} from {$item->label()}", ['stakeholder' => $stakeholder->name, 'stakeholder_id' => $stakeholder->id]);
                }

                $count++;
            }

            return $count;
        });
    }
}
