<?php

namespace App\Support\Import;

/**
 * What an import does with one row of the file.
 */
enum ImportOutcome: string
{
    case New = 'new';
    case Update = 'update';
    case Skip = 'skip';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Update => 'Update',
            self::Skip => 'Skip',
        };
    }
}
