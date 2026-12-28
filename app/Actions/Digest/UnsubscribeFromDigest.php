<?php

namespace App\Actions\Digest;

use App\Actions\Action;
use App\Models\Stakeholder;
use App\Support\Actor\Actor;
use App\Support\Actor\ActorKind;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Turns a stakeholder's digest off from their unsubscribe link and records when, leaving their alerts on. A digest
 * already off writes nothing. Only the system unsubscribes, once the link's token is read.
 */
class UnsubscribeFromDigest extends Action
{
    /**
     * @param  int  $stakeholderId  the id the link's token holds
     * @return bool whether it changed
     *
     * @throws AuthorizationException for anyone but the system
     * @throws ModelNotFoundException when no stakeholder has the id
     */
    public function handle(Actor $actor, int $stakeholderId): bool
    {
        $this->guard($actor, fn (): bool => $actor->kind === ActorKind::System);

        return $this->transaction(function () use ($actor, $stakeholderId): bool {
            $stakeholder = Stakeholder::query()->findOrFail($stakeholderId);

            if (! $stakeholder->digest_enabled) {
                return false;
            }

            $stakeholder->forceFill(['digest_enabled' => false, 'unsubscribed_at' => now()])->save();

            $this->record($actor, $stakeholder, 'stakeholder.unsubscribed', "{$stakeholder->name} unsubscribed from the monthly digest",
                ['digest_enabled' => true], ['digest_enabled' => false]);

            return true;
        });
    }
}
