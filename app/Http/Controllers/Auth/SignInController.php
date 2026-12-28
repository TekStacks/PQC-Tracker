<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\SignInWithPassword;
use App\Actions\Auth\SignOut;
use App\Exceptions\SignInRefused;
use App\Http\Controllers\Controller;
use App\Models\OidcSettings;
use App\Models\User;
use App\Support\Actor\ResolveActor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The sign-in box and its email and password form.
 */
class SignInController extends Controller
{
    use StartsSession;

    /**
     * Shows the Microsoft button once it is configured, then the form or that password sign-in is off; or that
     * nothing is set up yet when Microsoft sign-in is not configured and no user exists.
     */
    public function show(): View
    {
        $settings = OidcSettings::current();
        $configured = OidcSettings::signInConfigured();

        return view('auth.sign-in', [
            'notSetUp' => ! $configured && ! User::query()->exists(),
            'passwordOff' => (bool) $settings?->only_way_in,
            'microsoft' => $configured ? $settings->label() : null,
        ]);
    }

    /**
     * Signs a local user in and sends them where they were headed, else to their role's first section.
     *
     * @throws ValidationException when the sign-in is refused
     */
    public function store(Request $request, SignInWithPassword $signIn, ResolveActor $resolve): RedirectResponse
    {
        $credentials = $request->validate(['email' => ['required', 'string', 'max:255'], 'password' => ['required', 'string', 'max:1000']]);

        try {
            $user = $signIn->handle($resolve->current(), $credentials['email'], $credentials['password']);
        } catch (SignInRefused $e) {
            throw ValidationException::withMessages(['email' => $e->getMessage()]);
        }

        return $this->startSession($request, $user);
    }

    /**
     * Ends the tracker session, never the Microsoft one, and returns to the sign-in box.
     */
    public function destroy(Request $request, SignOut $signOut, ResolveActor $resolve): RedirectResponse
    {
        $signOut->handle($resolve->current());

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
