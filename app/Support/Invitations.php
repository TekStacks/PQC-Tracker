<?php

namespace App\Support;

use App\Models\OidcSettings;
use App\Models\User;
use App\Notifications\Invitation;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Support\Facades\Password;
use Throwable;

/**
 * Invitation links: making one, checking one and mailing it. A person has at most one live link.
 */
final class Invitations
{
    /**
     * A new link's mail for the user, ending any earlier link. While the sign in provider is the only way in there is
     * no password to set, and the mail points to the sign-in page.
     */
    public function prepare(User $user): Invitation
    {
        $settings = OidcSettings::current();
        $provider = OidcSettings::signInConfigured() ? $settings->label() : null;

        if ($settings?->only_way_in) {
            return new Invitation(route('login'), false, $provider);
        }

        return new Invitation(route('invite.show', ['user' => $user->id, 'token' => $this->broker()->createToken($user)]), true, $provider);
    }

    /**
     * Mails the invitation, reporting a failure.
     *
     * @return bool whether the mail was handed to the mail server
     */
    public function send(User $user, Invitation $invitation): bool
    {
        try {
            $user->notifyNow($invitation);
        } catch (Throwable $e) {
            report($e);

            return false;
        }

        return true;
    }

    /**
     * Whether the token still lets this user set a password: they are active, still waiting, and the sign in provider
     * is not the only way in.
     */
    public function accepts(User $user, string $token): bool
    {
        return $user->active && $user->awaitsInvite() && ! OidcSettings::current()?->only_way_in
            && $this->broker()->tokenExists($user, $token);
    }

    public function end(User $user): void
    {
        $this->broker()->deleteToken($user);
    }

    private function broker(): PasswordBroker
    {
        return Password::broker('invites');
    }
}
