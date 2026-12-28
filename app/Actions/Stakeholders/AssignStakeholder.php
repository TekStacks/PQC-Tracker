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
 * Assigns an active stakeholder to an item or a vendor. The audit entry is the item's or the vendor's.
 */
class AssignStakeholder extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without stakeholders.edit
     * @throws ActionRefused when the stakeholder is deactivated or already assigned
     */
    public function handle(Actor $actor, Stakeholder $stakeholder, Item|Vendor $subject): void
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'stakeholders.edit'));

        $this->transaction(function () use ($actor, $stakeholder, $subject): void {
            $stakeholder->refresh();
            $name = $subject instanceof Item ? $subject->label() : $subject->name;

            if ($stakeholder->deactivated_at !== null) {
                throw new ActionRefused("{$stakeholder->name} is deactivated. Restore them first.");
            }

            if ($subject->stakeholders()->whereKey($stakeholder->id)->exists()) {
                throw new ActionRefused("{$stakeholder->name} is already assigned to {$name}.");
            }

            $subject->stakeholders()->attach($stakeholder->id);

            $this->record($actor, $subject, 'stakeholder.assigned', "Assigned {$stakeholder->name} to {$name}", [], ['stakeholder' => $stakeholder->name, 'stakeholder_id' => $stakeholder->id]);
        });
    }
}
