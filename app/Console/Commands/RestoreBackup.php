<?php

namespace App\Console\Commands;

use App\Actions\Backup\RecordRestore;
use App\Support\Actor\Actor;
use App\Support\Actor\Channel;
use App\Support\Backup\Backups;
use Illuminate\Console\Command;
use RuntimeException;
use Throwable;

/**
 * Replaces the database, the stored files and the keys with those in a backup, once it has decrypted and checked the
 * whole backup, and records the restore in the restored audit log. A backup that fails to decrypt or check changes
 * nothing.
 */
class RestoreBackup extends Command
{
    protected $signature = 'tracker:restore
        {backup : The backup file, by path or by name in the backup directory}
        {--force : Restore without asking}';

    protected $description = 'Replace the database, stored files and keys with a backup';

    public function handle(Backups $backups, RecordRestore $record): int
    {
        $backup = (string) $this->argument('backup');

        if (! $this->option('force') && ! $this->confirm("Replace the database, stored files and keys with {$backup}?")) {
            $this->line('Nothing was restored.');

            return self::FAILURE;
        }

        try {
            $backups->restore($backup);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());
            $this->line('Nothing was restored.');

            return self::FAILURE;
        }

        try {
            $record->handle(Actor::system(Channel::Console, 'tracker:restore'), basename($backup));
        } catch (Throwable $e) {
            report($e);
            $this->error('The audit entry was not written: '.$e->getMessage());
        }
        $this->info("Restored {$backup}. Restart the queue and scheduler so they open the restored database.");

        return self::SUCCESS;
    }
}
