<?php

namespace App\Actions\Profile;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Support\Actor\Actor;
use App\Support\Actor\ActorKind;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Stops showing the person the welcome card. It is an interface preference, so it writes no audit entry and checks no
 * ability: a person changes only their own.
 */
class CloseWelcome extends Action implements BrowserOnly
{
    /**
     * @throws AuthorizationException when the Actor is the system, which has no welcome card
     */
    public function handle(Actor $actor): void
    {
        $this->guard($actor, fn (): bool => $actor->kind === ActorKind::User);

        $user = $actor->person;

        $this->transaction(function () use ($user): void {
            $user->forceFill(['show_welcome' => false])->save();
        });
    }

    protected function browserUrl(): string
    {
        return route('dashboard');
    }
}
