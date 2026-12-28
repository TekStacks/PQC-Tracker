<?php

namespace App\Http\Middleware;

use App\Actions\Auth\SignInWithPassword;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs the user out and returns them to the sign-in box when their account is turned off, when they have been idle
 * past the session lifetime, or when the absolute limit since sign-in has passed.
 */
class EndSession
{
    public const SIGNED_IN_AT = 'session_signed_in_at';

    private const LAST_SEEN_AT = 'session_last_seen_at';

    private const ENDED = 'Your session ended. Sign in again.';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            return $next($request);
        }

        $session = $request->session();
        $now = now()->getTimestamp();
        $signedInAt = $session->get(self::SIGNED_IN_AT) ?? $now;
        $lastSeenAt = $session->get(self::LAST_SEEN_AT) ?? $now;

        $reason = match (true) {
            ! $user->active => SignInWithPassword::TURNED_OFF,
            $now - $signedInAt >= (int) config('session.absolute_lifetime') * 60 => self::ENDED,
            $now - $lastSeenAt >= (int) config('session.lifetime') * 60 => self::ENDED,
            default => null,
        };

        if ($reason !== null) {
            Auth::logout();
            $session->invalidate();
            $session->regenerateToken();

            return redirect()->route('login')->with('status', $reason);
        }

        $session->put([self::SIGNED_IN_AT => $signedInAt, self::LAST_SEEN_AT => $now]);

        return $next($request);
    }
}
