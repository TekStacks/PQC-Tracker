<?php

namespace App\Support\Backup;

use RuntimeException;

/**
 * A backup that cannot be restored: it does not decrypt, or what it holds is incomplete or not a tracker backup.
 */
class BackupUnreadable extends RuntimeException
{
    public static function damaged(): self
    {
        return new self('The backup cannot be read: the passphrase is wrong, or the file is damaged or incomplete.');
    }
}
