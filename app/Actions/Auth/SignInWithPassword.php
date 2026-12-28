<?php

namespace App\Actions\Auth;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Exceptions\SignInRefused;
use App\Models\OidcSettings;
use App\Models\User;
use App\Support\Actor\Actor;
use App\Support\Actor\Channel;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Checks a local user's email and password and records the sign-in, or records the refusal and its reason. Refused
 * for everyone while Microsoft is the only way in, and for a turned off user whatever the password. Starting the
 * session is the caller's job.
 */
class SignInWithPassword extends Action implements BrowserOnly
{
    public const BAD_CREDENTIALS = 'That email and password do not match an account.';

    public const TURNED_OFF = 'Your access has been turned off. Contact an administrator.';

    public function __construct(private RecordRefusedSignIn $recordRefusal) {}

    /**
     * @param  Actor  $actor  the signed out visitor making the attempt
     * @return User the user signed in
     *
     * @throws AuthorizationException off the web channel
     * @throws SignInRefused
     */
    public function handle(Actor $actor, string $email, string $password): User
    {
        $this->guard($actor, fn (): bool => $actor->channel === Channel::Web);

        $email = Str::lower(trim($email));
        $user = User::query()->whereRaw('lower(email) = ?', [$email])->first();

        $settings = OidcSettings::current();
        if ($settings?->only_way_in) {
            $this->refuse($actor, 'password_sign_in_off', "Password sign-in is turned off. Sign in with {$settings->label()}.", $email, $user);
        }

        // A missing account still costs one hash check, so the response time does not reveal which emails exist.
        $matches = Hash::check($password, $user?->password ?? self::unusableHash());
        if ($user !== null && ! $user->active) {
            $this->refuse($actor, 'turned_off', self::TURNED_OFF, $email, $user);
        }
        if ($user?->password === null || ! $matches) {
            $this->refuse($actor, 'bad_credentials', self::BAD_CREDENTIALS, $email, $user);
        }

        return $this->transaction(function () use ($user): User {
            $user->forceFill(['last_signed_in_at' => now()])->save();

            $this->record(Actor::user($user, Channel::Web), $user, 'user.signed_in', "Signed in with a password as {$user->email}");

            return $user;
        });
    }

    /**
     * @throws SignInRefused always
     */
    private function refuse(Actor $actor, string $reason, string $message, string $email, ?User $user): never
    {
        $this->recordRefusal->handle($actor, $reason, $email, $user);

        throw new SignInRefused($reason, $message);
    }

    private static function unusableHash(): string
    {
        static $hash = null;

        return $hash ??= Hash::make(Str::random(40));
    }
}
