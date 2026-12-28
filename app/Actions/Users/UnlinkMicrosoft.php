<?php

namespace App\Actions\Users;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Exceptions\ActionRefused;
use App\Models\OidcSettings;
use App\Models\User;
use App\Notifications\SecurityNotice;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Throwable;

/**
 * Unlinks a user's Microsoft account so it can no longer sign in as them, then emails them a security notice naming
 * the account. A person may unlink their own account; anyone else's needs users.update. Refused while only Microsoft
 * sign-in is allowed. Unlinking an unlinked user writes nothing.
 */
class UnlinkMicrosoft extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @return bool whether it changed
     *
     * @throws AuthorizationException without users.update, unless the user is the person acting
     * @throws ActionRefused while only Microsoft sign-in is allowed
     */
    public function handle(Actor $actor, User $user): bool
    {
        $this->guard($actor, fn (): bool => $actor->person?->is($user) || $this->permission->allows($actor, 'users.update'));

        $settings = OidcSettings::current();
        $label = $settings?->label() ?? 'Microsoft';

        if ($settings?->only_way_in) {
            throw new ActionRefused("The tracker signs in with {$label} only, so a {$label} account cannot be unlinked.");
        }
        if ($user->external_id === null) {
            return false;
        }

        $account = $user->identity_email;

        $this->transaction(function () use ($actor, $user, $account): void {
            $user->forceFill(['identity_provider' => null, 'external_id' => null, 'identity_issuer' => null, 'identity_email' => null])->save();

            $this->record($actor, $user, 'user.microsoft_unlinked', "Unlinked the Microsoft account from {$user->email}",
                array_filter(['account' => $account]));
        });

        $this->notify($actor, $user, $label, $account);

        return true;
    }

    /**
     * Sends the security notice. A mail failure is reported and never undoes the unlink.
     */
    private function notify(Actor $actor, User $user, string $label, ?string $account): void
    {
        try {
            $user->notifyNow(new SecurityNotice(
                "Your {$label} account was unlinked",
                "Your {$label} account".($account ? " ({$account})" : '').' was unlinked and can no longer be used to sign in.',
                $actor->person?->is($user) ? SecurityNotice::NOT_YOU : SecurityNotice::BY_ADMIN,
            ));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
