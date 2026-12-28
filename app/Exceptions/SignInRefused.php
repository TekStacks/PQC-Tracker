<?php

namespace App\Exceptions;

/**
 * A sign-in was refused. The message is shown on the sign-in box; the reason is the key the audit log records.
 */
class SignInRefused extends ActionRefused
{
    public function __construct(public readonly string $reason, string $message)
    {
        parent::__construct($message);
    }
}
