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
 * Restores a deactivated stakeholder with the assignments they had.
 */
class RestoreStakeholder extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without stakeholders.edit
     * @throws ActionRefused when the stakeholder is not deactivated
     */
    public function handle(Actor $actor, Stakeholder $stakeholder): void
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'stakeholders.edit'));

        $this->transaction(function () use ($actor, $stakeholder): void {
            $stakeholder->refresh();

            if ($stakeholder->deactivated_at === null) {
                throw new ActionRefused("{$stakeholder->name} is not deactivated.");
            }

            $stakeholder->forceFill(['deactivated_at' => null])->save();

            $this->record($actor, $stakeholder, 'stakeholder.restored', "Restored stakeholder {$stakeholder->name}");
        });
    }
}
