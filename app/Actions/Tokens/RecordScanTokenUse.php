<?php

namespace App\Actions\Tokens;

use App\Actions\Action;
use App\Models\ScanToken;
use App\Support\Actor\Actor;
use App\Support\Actor\ActorKind;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Stamps the scan token the Actor is with the time it was last used. Writes no audit entry.
 */
class RecordScanTokenUse extends Action
{
    /**
     * @throws AuthorizationException when the Actor is not a scan token
     */
    public function handle(Actor $actor): void
    {
        $this->guard($actor, fn (): bool => $actor->kind === ActorKind::Token && $actor->token !== null);

        $this->transaction(function () use ($actor): void {
            ScanToken::query()->find($actor->token->id)?->forceFill(['last_used_at' => now()])->save();
        });
    }
}
