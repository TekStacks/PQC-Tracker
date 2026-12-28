<?php

namespace App\Actions\Users;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Support\Actor\Actor;
use App\Support\Actor\ActorKind;
use App\Support\Passwords;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Sets a new password for the person acting, who must already have one, and clears the must-change-password flag.
 * The current password is required unless the person is flagged to change a starting password, and the new one must
 * differ from it.
 */
class ChangeOwnPassword extends Action implements BrowserOnly
{
    public const WRONG_CURRENT = 'This password does not match our records.';

    /**
     * @param  string|null  $current  the current password; not needed while the person must change a starting one
     *
     * @throws AuthorizationException when the Actor is not a person with a password
     * @throws ValidationException when the current password is wrong, or the new one is too short or is the current one
     */
    public function handle(Actor $actor, string $password, ?string $current = null): void
    {
        $this->guard($actor, fn (): bool => $actor->kind === ActorKind::User && $actor->person->password !== null);

        $user = $actor->person;

        if (! $user->must_change_password && ($current === null || ! Hash::check($current, $user->password))) {
            throw ValidationException::withMessages(['current_password' => self::WRONG_CURRENT]);
        }
        Validator::make(['password' => $password], ['password' => Passwords::rules()], Passwords::messages())->validate();
        if (Hash::check($password, $user->password)) {
            throw ValidationException::withMessages(['password' => 'Choose a password different from your current one.']);
        }

        $this->transaction(function () use ($actor, $user, $password): void {
            $user->forceFill(['password' => $password, 'must_change_password' => false])->save();

            $this->record($actor, $user, 'user.password_changed', "Changed the password for {$user->email}");
        });
    }

    protected function browserUrl(): string
    {
        return route('password.change');
    }
}
