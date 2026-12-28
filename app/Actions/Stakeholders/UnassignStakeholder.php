<?php

namespace App\Actions\Stakeholders;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Exceptions\ActionRefused;
use App\Models\Item;
use App\Models\Stakeholder;
use App\Models\Vendor;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Removes a stakeholder from an item or a vendor, deactivated or not. The audit entry is the item's or the vendor's.
 */
class UnassignStakeholder extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without stakeholders.edit
     * @throws ActionRefused when the stakeholder is not assigned
     */
    public function handle(Actor $actor, Stakeholder $stakeholder, Item|Vendor $subject): void
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'stakeholders.edit'));

        $this->transaction(function () use ($actor, $stakeholder, $subject): void {
            $name = $subject instanceof Item ? $subject->label() : $subject->name;

            if ($subject->stakeholders()->detach($stakeholder->id) === 0) {
                throw new ActionRefused("{$stakeholder->name} is not assigned to {$name}.");
            }

            $this->record($actor, $subject, 'stakeholder.unassigned', "Removed {$stakeholder->name} from {$name}", ['stakeholder' => $stakeholder->name, 'stakeholder_id' => $stakeholder->id]);
        });
    }
}
