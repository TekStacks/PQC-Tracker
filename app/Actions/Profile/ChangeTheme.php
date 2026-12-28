<?php

namespace App\Actions\Profile;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Enums\Theme;
use App\Exceptions\BrowserOnlyException;
use App\Support\Actor\Actor;
use App\Support\Actor\ActorKind;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Saves the person's color theme. It is an interface preference, so it writes no audit entry and checks no ability:
 * a person changes only their own. Choosing the theme they already have changes nothing.
 */
class ChangeTheme extends Action implements BrowserOnly
{
    /**
     * @throws BrowserOnlyException
     * @throws AuthorizationException when the Actor is the system, which has no theme
     */
    public function handle(Actor $actor, Theme $theme): void
    {
        $this->guard($actor, fn (): bool => $actor->kind === ActorKind::User);

        $user = $actor->person;

        if ($user->theme === $theme) {
            return;
        }

        $this->transaction(function () use ($user, $theme): void {
            $user->theme = $theme;
            $user->save();
        });
    }

    protected function browserUrl(): string
    {
        return route('dashboard');
    }
}
