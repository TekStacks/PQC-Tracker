<?php

namespace App\Http\Controllers\Auth;

use App\Http\Middleware\EndSession;
use App\Models\User;
use App\Support\Navigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Starts the session for a user whose sign-in passed, however they signed in.
 */
trait StartsSession
{
    /**
     * Signs the user in on a fresh session id and sends them to change a starting password, else where they were
     * headed, else to their role's first section.
     */
    protected function startSession(Request $request, User $user): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put(EndSession::SIGNED_IN_AT, now()->getTimestamp());

        if ($user->must_change_password) {
            return redirect()->route('password.change');
        }

        $home = Navigation::home($user);

        return redirect()->intended($home === null ? route('home') : route($home['route']));
    }
}
