<?php

namespace App\Auth;

use App\Models\User;

/**
 * "Confirm it is you": whether the signed in person confirmed their password in this session recently enough. A
 * person with no password is never asked.
 */
final class StepUp
{
    /** The session key holding when the password was last confirmed, as a Unix timestamp. */
    public const KEY = 'auth.password_confirmed_at';

    /** Five wrong tries a minute per account. */
    public const MAX_ATTEMPTS = 5;

    /**
     * Whether the person must confirm their password before a sensitive change.
     */
    public static function needed(User $user): bool
    {
        return $user->password !== null && ! self::confirmed();
    }

    public static function confirmed(): bool
    {
        $at = (int) session(self::KEY, 0);

        return $at > 0 && now()->getTimestamp() - $at < (int) config('auth.password_timeout');
    }

    public static function stamp(): void
    {
        session()->put(self::KEY, now()->getTimestamp());
    }
}
