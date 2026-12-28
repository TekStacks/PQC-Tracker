<?php

namespace App\Actions\Stakeholders;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Exceptions\ActionRefused;
use App\Models\Stakeholder;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Deactivates a stakeholder, so they cannot be newly assigned. Their record and assignments are kept.
 */
class DeactivateStakeholder extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without stakeholders.edit
     * @throws ActionRefused when the stakeholder is already deactivated
     */
    public function handle(Actor $actor, Stakeholder $stakeholder): void
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'stakeholders.edit'));

        $this->transaction(function () use ($actor, $stakeholder): void {
            $stakeholder->refresh();

            if ($stakeholder->deactivated_at !== null) {
                throw new ActionRefused("{$stakeholder->name} is already deactivated.");
            }

            $stakeholder->forceFill(['deactivated_at' => now()])->save();

            $this->record($actor, $stakeholder, 'stakeholder.deactivated', "Deactivated stakeholder {$stakeholder->name}");
        });
    }
}
