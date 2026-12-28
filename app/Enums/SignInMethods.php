<?php

namespace App\Enums;

/**
 * How a user can sign in: with a password, with Microsoft, or with both.
 */
enum SignInMethods: string
{
    case Password = 'password';
    case Microsoft = 'microsoft';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::Password => 'Password',
            self::Microsoft => 'Microsoft',
            self::Both => 'Both',
        };
    }
}
