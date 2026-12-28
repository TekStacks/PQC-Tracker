<?php

namespace App\Actions\Users;

use App\Actions\Action;
use App\Actions\Auth\SignInWithMicrosoft;
use App\Actions\Auth\SignInWithPassword;
use App\Actions\BrowserOnly;
use App\Exceptions\SignInRefused;
use App\Models\OidcSettings;
use App\Models\User;
use App\Notifications\SecurityNotice;
use App\Support\Actor\Actor;
use App\Support\Actor\Channel;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Throwable;

/**
 * Links the Microsoft account in a checked ID token to the signed in person who started the link, marks their email
 * proven, and emails them a security notice naming the account. Each refusal is recorded with its reason.
 */
class LinkMicrosoft extends Action implements BrowserOnly
{
    public const OTHER_USER = 'That link was not started from this account. Start again from My account.';

    public const ALREADY_LINKED = 'Your account is already linked to a sign in provider.';

    public const TAKEN = 'That account at your provider is already linked to someone else here.';

    /**
     * @param  Actor  $actor  the person signed in when the browser came back from the provider
     * @param  int|null  $startedBy  the user who started the link
     * @param  array<string, mixed>  $claims  the ID token's claims, already checked
     * @return User the user linked
     *
     * @throws AuthorizationException off the web channel
     * @throws SignInRefused
     */
    public function handle(Actor $actor, ?int $startedBy, array $claims): User
    {
        $this->guard($actor, fn (): bool => $actor->channel === Channel::Web);

        $label = OidcSettings::current()?->label() ?? 'Microsoft';
        $user = $actor->person;

        if ($user === null || $startedBy === null || $startedBy !== $user->getKey()) {
            $this->refuse($actor, $user, 'link_other_user', self::OTHER_USER, $label);
        }
        if (! $user->active) {
            $this->refuse($actor, $user, 'turned_off', SignInWithPassword::TURNED_OFF, $label);
        }
        if ($user->external_id !== null) {
            $this->refuse($actor, $user, 'link_already_linked', self::ALREADY_LINKED, $label);
        }
        // A subject counts as taken whatever its issuer, so links made under an earlier issuer still hold it.
        if (User::query()->where('identity_provider', SignInWithMicrosoft::PROVIDER)->where('external_id', $claims['sub'])->exists()) {
            $this->refuse($actor, $user, 'link_taken', self::TAKEN, $label);
        }

        $email = is_string($claims['email'] ?? null) && trim($claims['email']) !== '' ? Str::lower(trim($claims['email'])) : null;

        $this->transaction(function () use ($actor, $user, $claims, $email, $label): void {
            $user->forceFill(['identity_provider' => SignInWithMicrosoft::PROVIDER, 'external_id' => $claims['sub'], 'identity_issuer' => $claims['iss'],
                'identity_email' => $email, 'email_verified_at' => $user->email_verified_at ?? now()])->save();

            $this->record($actor, $user, 'user.microsoft_linked', "Linked {$user->email} to the {$label} account".($email ? " {$email}" : ''),
                [], array_filter(['identity_email' => $email]));
        });

        $this->notify($user, $label, $email);

        return $user;
    }

    /**
     * Sends the security notice. A mail failure is reported and never undoes the link.
     */
    private function notify(User $user, string $label, ?string $account): void
    {
        try {
            $user->notifyNow(SecurityNotice::linked($label, $account));
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * @throws SignInRefused always
     */
    private function refuse(Actor $actor, ?User $user, string $reason, string $message, string $label): never
    {
        $for = $user === null ? '' : " for {$user->email}";

        $this->transaction(fn () => $this->record($actor, $user, 'user.microsoft_link_refused',
            "Refused a {$label} link{$for}: {$reason}", [], ['reason' => $reason]));

        throw new SignInRefused($reason, $message);
    }
}
