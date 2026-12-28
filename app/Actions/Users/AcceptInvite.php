<?php

namespace App\Actions\Users;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Exceptions\ActionRefused;
use App\Models\User;
use App\Support\Actor\Actor;
use App\Support\Actor\Channel;
use App\Support\Invitations;
use App\Support\Passwords;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Sets an invited user's first password from their link, which then stops working.
 */
class AcceptInvite extends Action implements BrowserOnly
{
    public const DEAD_LINK = 'This invitation no longer works.';

    public function __construct(private Invitations $invitations) {}

    /**
     * @param  Actor  $actor  the signed out visitor holding the link
     *
     * @throws AuthorizationException off the web channel
     * @throws ActionRefused when the link does not work
     * @throws ValidationException when the password breaks the rules
     */
    public function handle(Actor $actor, User $user, string $token, string $password): void
    {
        $this->guard($actor, fn (): bool => $actor->channel === Channel::Web);

        if (! $this->invitations->accepts($user, $token)) {
            throw new ActionRefused(self::DEAD_LINK);
        }
        Validator::make(['password' => $password], ['password' => Passwords::rules()], Passwords::messages())->validate();

        $this->transaction(function () use ($user, $password): void {
            $user->forceFill(['password' => $password, 'email_verified_at' => now()])->save();
            $this->invitations->end($user);

            $this->record(Actor::user($user, Channel::Web), $user, 'user.invite_accepted', "Set a password from the invitation as {$user->email}");
        });
    }
}
