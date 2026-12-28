<?php

namespace App\Actions\Users;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Auth\StepUp;
use App\Support\Actor\Actor;
use App\Support\Actor\ActorKind;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * "Confirm it is you": checks the acting person's password and marks this session as confirmed. A wrong password and
 * a try past the limit of five a minute per account are refused and audited.
 */
class ConfirmPassword extends Action implements BrowserOnly
{
    public const WRONG = 'This password does not match our records.';

    /**
     * @throws AuthorizationException when the Actor is not a person with a password
     * @throws ValidationException when the password is wrong or there were too many wrong tries this minute
     */
    public function handle(Actor $actor, string $password): void
    {
        $this->guard($actor, fn (): bool => $actor->kind === ActorKind::User && $actor->person->password !== null);

        $user = $actor->person;
        $limiter = "step-up|{$user->id}";

        if (RateLimiter::tooManyAttempts($limiter, StepUp::MAX_ATTEMPTS)) {
            $this->refuse($actor, 'too_many_tries');

            throw ValidationException::withMessages(['confirmable_password' => 'Too many tries. Try again in '.RateLimiter::availableIn($limiter).' seconds.']);
        }

        if (! Hash::check($password, $user->password)) {
            RateLimiter::hit($limiter, 60);
            $this->refuse($actor, 'wrong_password');

            throw ValidationException::withMessages(['confirmable_password' => self::WRONG]);
        }

        RateLimiter::clear($limiter);
        StepUp::stamp();
    }

    private function refuse(Actor $actor, string $reason): void
    {
        $user = $actor->person;

        $this->transaction(fn () => $this->record($actor, $user, 'user.password_confirm_refused',
            "Refused a password confirmation for {$user->email}: {$reason}", [], ['reason' => $reason]));
    }
}
