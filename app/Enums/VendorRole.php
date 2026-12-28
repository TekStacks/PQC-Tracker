<?php

namespace App\Enums;

/**
 * What a vendor does for the organization.
 */
enum VendorRole: string
{
    case Core = 'core';
    case Card = 'card';
    case DigitalBanking = 'digital_banking';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Core => 'Core',
            self::Card => 'Card',
            self::DigitalBanking => 'Digital banking',
            self::Other => 'Other',
        };
    }
}
