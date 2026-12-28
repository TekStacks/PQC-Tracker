<?php

namespace App\Actions\Auth;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Support\Actor\Actor;
use App\Support\Actor\ActorKind;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Records a person signing out. Ending the session is the caller's job, and only the tracker's session ends.
 */
class SignOut extends Action implements BrowserOnly
{
    /**
     * @throws AuthorizationException when the Actor is not a person
     */
    public function handle(Actor $actor): void
    {
        $this->guard($actor, fn (): bool => $actor->kind === ActorKind::User);

        $user = $actor->person;

        $this->transaction(fn () => $this->record($actor, $user, 'user.signed_out', "Signed out {$user->email}"));
    }
}
