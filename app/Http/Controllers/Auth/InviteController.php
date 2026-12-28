<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Users\AcceptInvite;
use App\Exceptions\ActionRefused;
use App\Http\Controllers\Controller;
use App\Models\OidcSettings;
use App\Models\User;
use App\Support\Actor\ResolveActor;
use App\Support\Invitations;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/**
 * The page an invitation link opens, where the invited person sets their password.
 */
class InviteController extends Controller
{
    public function show(User $user, string $token, Invitations $invitations): Response
    {
        return $invitations->accepts($user, $token)
            ? response()->view('auth.accept-invite', [
                'user' => $user,
                'token' => $token,
                'microsoft' => OidcSettings::signInConfigured() ? OidcSettings::current()->label() : null,
            ])
            : response()->view('auth.invite-refused', status: 403);
    }

    /**
     * Sets the password and sends them to sign in with it.
     *
     * @throws ValidationException
     */
    public function store(Request $request, User $user, string $token, AcceptInvite $accept, ResolveActor $resolve): Response|RedirectResponse
    {
        $data = $request->validate(['password' => ['required', 'string', 'confirmed']], [
            'password.required' => 'Enter a password.',
            'password.confirmed' => 'The two passwords do not match.',
        ]);

        try {
            $accept->handle($resolve->current(), $user, $token, $data['password']);
        } catch (ActionRefused) {
            return response()->view('auth.invite-refused', status: 403);
        }

        return redirect()->route('login')->with('status', 'Your password is set. Sign in.');
    }
}
