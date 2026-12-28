<?php

namespace App\Actions\Digest;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Exceptions\ActionRefused;
use App\Models\Stakeholder;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Turns a stakeholder's digest back on after they unsubscribed, clearing when they did.
 */
class ResubscribeToDigest extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without stakeholders.edit
     * @throws ActionRefused when the digest is already on
     */
    public function handle(Actor $actor, Stakeholder $stakeholder): void
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'stakeholders.edit'));

        $this->transaction(function () use ($actor, $stakeholder): void {
            $stakeholder->refresh();

            if ($stakeholder->digest_enabled) {
                throw new ActionRefused("{$stakeholder->name}'s digest is already on.");
            }

            $stakeholder->forceFill(['digest_enabled' => true, 'unsubscribed_at' => null])->save();

            $this->record($actor, $stakeholder, 'stakeholder.resubscribed', "Turned the monthly digest back on for {$stakeholder->name}",
                ['digest_enabled' => false], ['digest_enabled' => true]);
        });
    }
}
