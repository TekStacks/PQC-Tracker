<?php

namespace App\Actions\Auth;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Auth\Oidc\OidcDebug;
use App\Auth\Oidc\VerifiedEmailClaims;
use App\Enums\Role;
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
 * Finds the tracker account for a checked ID token and records the sign-in, or records the refusal and its reason.
 * The account is the one linked to the token's issuer and subject, else the unlinked one with the email the token
 * confirms, which is linked and emailed a security notice, else a new one when the email's domain is allowed.
 * Starting the session is the caller's job.
 */
class SignInWithMicrosoft extends Action implements BrowserOnly
{
    public const PROVIDER = 'oidc';

    public const EMAIL_UNVERIFIED = 'Your provider did not confirm your email address, so the tracker cannot find your account. Ask your administrator.';

    public function __construct(private RecordRefusedSignIn $recordRefusal, private VerifiedEmailClaims $verifiedClaims, private OidcDebug $debug) {}

    /**
     * @param  Actor  $actor  the signed out visitor returning from the provider
     * @param  array<string, mixed>  $claims  the ID token's claims, already checked
     * @return User the user signed in
     *
     * @throws AuthorizationException off the web channel
     * @throws SignInRefused
     */
    public function handle(Actor $actor, array $claims): User
    {
        $this->guard($actor, fn (): bool => $actor->channel === Channel::Web);

        $settings = OidcSettings::current();
        $label = $settings?->label() ?? 'Microsoft';
        $email = is_string($claims['email'] ?? null) ? Str::lower(trim($claims['email'])) : '';

        $user = User::query()->where('identity_provider', self::PROVIDER)->where('external_id', $claims['sub'])
            ->where('identity_issuer', $claims['iss'])->first();
        if ($user !== null) {
            $this->debug->verdict("not checked: the subject is already linked to {$user->email}");
            $this->refuseTurnedOff($actor, $user, $email, $label);

            return $this->transaction(function () use ($user, $claims, $email, $settings, $label): User {
                if ($settings?->only_way_in) {
                    $this->follow($user, $claims, $email, $label);
                }

                return $this->signIn($user, $label);
            });
        }

        [$confirmed, $verdict] = $email === '' ? [false, 'not confirmed: no email'] : $this->emailVerdict($claims, $email);
        $this->debug->verdict($verdict);
        if (! $confirmed) {
            $this->refuse($actor, 'email_unverified', self::EMAIL_UNVERIFIED, $email, null, $label);
        }

        $candidate = User::query()->whereRaw('lower(email) = ?', [$email])->first();
        if ($candidate === null) {
            return $this->create($actor, $settings, $claims, $email, $label);
        }
        if ($candidate->external_id !== null) {
            $this->refuse($actor, 'linked_elsewhere', 'Your tracker account is linked to another sign in. Sign in the usual way.', $email, $candidate, $label);
        }
        $this->refuseTurnedOff($actor, $candidate, $email, $label);
        $this->refuseTakenSubject($actor, $claims, $email, $candidate, $label);

        $user = $this->transaction(function () use ($actor, $candidate, $claims, $email, $label): User {
            $candidate->forceFill(['identity_provider' => self::PROVIDER, 'external_id' => $claims['sub'], 'identity_issuer' => $claims['iss'], 'identity_email' => $email])->save();
            $this->record($actor, $candidate, 'user.microsoft_linked', "Linked {$candidate->email} to the {$label} account {$email}", [], ['identity_email' => $email]);

            return $this->signIn($candidate, $label);
        });

        // A mail failure is reported and never undoes the link or the sign-in.
        try {
            $user->notifyNow(SecurityNotice::linked($label, $email));
        } catch (Throwable $e) {
            report($e);
        }

        return $user;
    }

    /**
     * Creates the user with the default role when the email's domain is allowed and the role is not Admin.
     *
     * @param  array<string, mixed>  $claims
     *
     * @throws SignInRefused
     */
    private function create(Actor $actor, ?OidcSettings $settings, array $claims, string $email, string $label): User
    {
        $role = $settings?->default_role;
        if ($role === null || $role === Role::Admin || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ! $settings->allowsEmail($email)) {
            $this->refuse($actor, 'no_account', "There is no tracker account for {$email}. Ask your administrator to invite you.", $email, null, $label);
        }
        $this->refuseTakenSubject($actor, $claims, $email, null, $label);

        $name = is_string($claims['name'] ?? null) ? trim($claims['name']) : '';

        return $this->transaction(function () use ($actor, $claims, $email, $name, $role, $label): User {
            $user = new User(['name' => Str::limit($name !== '' ? $name : Str::before($email, '@'), 255, ''), 'email' => $email]);
            $user->forceFill(['identity_provider' => self::PROVIDER, 'external_id' => $claims['sub'], 'identity_issuer' => $claims['iss'],
                'identity_email' => $email, 'email_verified_at' => now(), 'role' => $role])->save();
            $this->record($actor, $user, 'user.microsoft_created', "Created {$email} as {$role->label()} on their first {$label} sign-in", [], ['role' => $role->value]);

            return $this->signIn($user, $label);
        });
    }

    /**
     * A subject counts as taken whatever its issuer, so links made under an earlier issuer still hold it.
     *
     * @param  array<string, mixed>  $claims
     *
     * @throws SignInRefused
     */
    private function refuseTakenSubject(Actor $actor, array $claims, string $email, ?User $user, string $label): void
    {
        if (User::query()->where('identity_provider', self::PROVIDER)->where('external_id', $claims['sub'])->exists()) {
            $this->refuse($actor, 'subject_taken', 'That account at your provider is already linked to someone else here. Ask your administrator.', $email, $user, $label);
        }
    }

    /**
     * Takes the name from the token, and the email when the token confirms it and no other user holds it; an email
     * someone else holds is refused and recorded, and the old one stays. Recorded with the provider as the actor.
     *
     * @param  array<string, mixed>  $claims
     * @param  string  $email  the token's email, trimmed and lowercased
     */
    private function follow(User $user, array $claims, string $email, string $label): void
    {
        $provider = Actor::system(Channel::Web, $label);

        $name = is_string($claims['name'] ?? null) ? trim($claims['name']) : '';
        if ($name !== '') {
            $user->name = Str::limit($name, 255, '');
        }

        if ($email !== '' && $email !== Str::lower($user->email) && filter_var($email, FILTER_VALIDATE_EMAIL) && $this->emailVerdict($claims, $email)[0]) {
            if (User::query()->whereRaw('lower(email) = ?', [$email])->whereKeyNot($user->getKey())->exists()) {
                $this->record($provider, $user, 'user.directory_email_refused',
                    "Kept {$user->email}: {$label} gave {$email}, which another user holds", [], ['email' => $email, 'reason' => 'taken']);
                $this->debug->verdict("not checked: the subject is already linked to {$user->email}; email not updated: {$email} is already used by someone else here");
            } else {
                $user->forceFill(['email' => $email, 'identity_email' => $email, 'email_verified_at' => now()]);
            }
        }

        if (! $user->isDirty(['name', 'email'])) {
            return;
        }

        $changed = array_keys($user->getDirty());
        $fields = array_values(array_intersect(['name', 'email'], $changed));
        $before = array_intersect_key($user->getOriginal(), array_flip($fields));
        $after = array_intersect_key($user->getAttributes(), array_flip($fields));
        $user->save();

        $this->record($provider, $user, 'user.directory_updated', "Updated {$user->email} from {$label}: ".implode(' and ', $fields), $before, $after);
    }

    /**
     * Marks the email proven, sets the last sign-in time and records the sign-in.
     */
    private function signIn(User $user, string $label): User
    {
        return $this->transaction(function () use ($user, $label): User {
            $user->forceFill(['last_signed_in_at' => now(), 'email_verified_at' => $user->email_verified_at ?? now()])->save();

            $this->record(Actor::user($user, Channel::Web), $user, 'user.signed_in', "Signed in with {$label} as {$user->email}", [], ['method' => 'microsoft']);

            return $user;
        });
    }

    /**
     * Whether the token confirms the email, and how, in words. Any verified claim present that is not exactly true
     * refuses. From an Entra issuer, the email also counts when it is one of the addresses in verified_primary_email.
     *
     * @param  array<string, mixed>  $claims
     * @param  string  $email  the token's email, trimmed and lowercased
     * @return array{0: bool, 1: string}
     */
    private function emailVerdict(array $claims, string $email): array
    {
        $issuer = (string) $claims['iss'];
        $names = $this->verifiedClaims->for($issuer);
        $present = array_intersect_key($claims, array_flip($names));
        $untrue = array_keys(array_filter($present, fn (mixed $value): bool => $value !== true));
        if ($untrue !== []) {
            return [false, 'not confirmed: '.implode(' and ', $untrue).' is not true'];
        }
        if ($present !== []) {
            return [true, 'confirmed by '.implode(' and ', array_keys($present))];
        }

        $entra = str_starts_with($issuer, VerifiedEmailClaims::ENTRA_ISSUER);
        if ($entra && $this->entraVerifiedPrimaryEmail($claims, $email)) {
            return [true, 'confirmed by verified_primary_email'];
        }

        return [false, 'not confirmed: no '.implode(', no ', $names).($entra ? ' and no matching verified_primary_email' : '')];
    }

    /**
     * Whether Entra's verified_primary_email claim, a list of addresses or a single one, holds the email.
     *
     * @param  array<string, mixed>  $claims
     */
    private function entraVerifiedPrimaryEmail(array $claims, string $email): bool
    {
        $verified = $claims['verified_primary_email'] ?? null;
        $verified = is_string($verified) ? [$verified] : $verified;

        return is_array($verified) && array_any($verified, fn (mixed $address): bool => is_string($address) && Str::lower(trim($address)) === $email);
    }

    /**
     * @throws SignInRefused
     */
    private function refuseTurnedOff(Actor $actor, User $user, string $email, string $label): void
    {
        if (! $user->active) {
            $this->refuse($actor, 'turned_off', SignInWithPassword::TURNED_OFF, $email, $user, $label);
        }
    }

    /**
     * @throws SignInRefused always
     */
    private function refuse(Actor $actor, string $reason, string $message, string $email, ?User $user, string $label): never
    {
        $this->recordRefusal->handle($actor, $reason, $email === '' ? null : $email, $user, $label);

        throw new SignInRefused($reason, $message);
    }
}
