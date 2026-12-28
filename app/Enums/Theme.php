<?php

namespace App\Enums;

/**
 * A person's color theme. Device follows the operating system.
 */
enum Theme: string
{
    case Light = 'light';
    case Dark = 'dark';
    case Device = 'device';

    public function label(): string
    {
        return match ($this) {
            self::Light => 'Light',
            self::Dark => 'Dark',
            self::Device => 'Device',
        };
    }
}
