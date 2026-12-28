<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Users\ChangeOwnPassword;
use App\Http\Controllers\Controller;
use App\Support\Actor\ResolveActor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The change-password screen a user with a starting password must complete before anything else.
 */
class PasswordChangeController extends Controller
{
    public function edit(Request $request): View|RedirectResponse
    {
        if (! $request->user()->must_change_password) {
            return redirect()->route('home');
        }

        return view('auth.change-password');
    }

    /**
     * Sets the new password and sends the user where they were headed, else home.
     *
     * @throws ValidationException
     */
    public function update(Request $request, ChangeOwnPassword $change, ResolveActor $resolve): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', 'string', 'confirmed']], [
            'password.required' => 'Enter a password.',
            'password.confirmed' => 'The two passwords do not match.',
        ]);

        $change->handle($resolve->current(), $data['password']);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }
}
