<?php

namespace App\Enums;

/**
 * How urgently an item needs work. Unset is an item nobody has judged yet.
 */
enum Priority: string
{
    case Critical = 'critical';
    case High = 'high';
    case Medium = 'medium';
    case Low = 'low';
    case Unset = 'unset';

    public function label(): string
    {
        return match ($this) {
            self::Critical => 'Critical',
            self::High => 'High',
            self::Medium => 'Medium',
            self::Low => 'Low',
            self::Unset => 'Unset',
        };
    }
}
