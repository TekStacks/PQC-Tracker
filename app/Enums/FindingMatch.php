<?php

namespace App\Enums;

/**
 * How a scanned row compares with the inventory when it is queued.
 */
enum FindingMatch: string
{
    case New = 'new';
    case Changed = 'changed';
    case Unreachable = 'unreachable';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Changed => 'Changed',
            self::Unreachable => 'Unreachable',
        };
    }
}
