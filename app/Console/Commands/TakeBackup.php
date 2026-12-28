<?php

namespace App\Console\Commands;

use App\Mail\BackupFailed;
use App\Queries\Users\ActiveAdminEmails;
use App\Support\Actor\Actor;
use App\Support\Actor\Channel;
use App\Support\Backup\Backups;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Writes one encrypted backup of the database, the stored files and the keys to the backup directory, then removes
 * the backups older than the days kept. A failure is emailed to every active Admin.
 */
class TakeBackup extends Command
{
    protected $signature = 'tracker:backup';

    protected $description = 'Write an encrypted backup of the database, stored files and keys';

    public function handle(Backups $backups, ActiveAdminEmails $activeAdmins): int
    {
        $startedAt = CarbonImmutable::now(config('alerts.timezone'));

        try {
            $this->info('Wrote '.$backups->take().'.');
            $this->info('Removed '.$backups->prune().' old backup(s).');
        } catch (Throwable $e) {
            report($e);
            $this->error($e->getMessage());
            $this->tellAdmins($activeAdmins, $startedAt, $e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function tellAdmins(ActiveAdminEmails $activeAdmins, CarbonImmutable $startedAt, string $reason): void
    {
        try {
            $admins = $activeAdmins->handle(Actor::system(Channel::Scheduler, 'tracker:backup'));
            foreach ($admins as $email) {
                Mail::to($email)->send(new BackupFailed($startedAt, $reason));
            }
        } catch (Throwable $e) {
            report($e);
            $this->error('The Admins could not be emailed: '.$e->getMessage());
        }
    }
}
