<?php

namespace App\Actions\Auth;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\User;
use App\Support\Actor\Actor;

/**
 * Records a refused sign-in with its reason and, when known, the email it was tried with. It changes nothing else.
 */
class RecordRefusedSignIn extends Action implements BrowserOnly
{
    /**
     * @param  Actor  $actor  the signed out visitor whose sign-in was refused
     * @param  string  $reason  a short key, such as bad_credentials or turned_off
     * @param  string|null  $email  the email tried, or null when the refusal came before one was known
     * @param  User|null  $user  the account the refusal is about, when there is one
     * @param  string  $method  how the sign-in was tried, as the sentence names it: password, or the provider's name
     */
    public function handle(Actor $actor, string $reason, ?string $email, ?User $user = null, string $method = 'password'): void
    {
        $this->guard($actor, fn (): bool => true);

        $for = $email === null ? '' : " for {$email}";

        $this->transaction(fn () => $this->record($actor, $user, 'user.sign_in_refused',
            "Refused a {$method} sign-in{$for}: {$reason}", [], array_filter(['reason' => $reason, 'email' => $email], fn ($v) => $v !== null)));
    }
}
