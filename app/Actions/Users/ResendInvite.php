<?php

namespace App\Actions\Users;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Exceptions\ActionRefused;
use App\Models\User;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\Invitations;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Mails a new invitation to a user who cannot sign in yet, ending the earlier link.
 */
class ResendInvite extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission, private Invitations $invitations) {}

    /**
     * @return bool whether the mail was sent
     *
     * @throws AuthorizationException without users.update
     * @throws ActionRefused when the user is turned off or can already sign in
     */
    public function handle(Actor $actor, User $user): bool
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'users.update'));

        if (! $user->active || ! $user->awaitsInvite()) {
            throw new ActionRefused('Only an active user who cannot sign in yet can be invited again.');
        }

        $invitation = $this->transaction(function () use ($actor, $user) {
            $this->record($actor, $user, 'user.invite_resent', "Sent a new invitation to {$user->email}");

            return $this->invitations->prepare($user);
        });

        return $this->invitations->send($user, $invitation);
    }
}
