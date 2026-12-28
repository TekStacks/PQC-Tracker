<?php

namespace App\Console\Commands;

use App\Actions\Updates\CheckForUpdate;
use App\Support\Actor\Actor;
use App\Support\Actor\Channel;
use Illuminate\Console\Command;

/**
 * Asks the PQC Tracker site for the latest version, acting as the scheduler. A failed check changes nothing.
 */
class CheckForUpdates extends Command
{
    protected $signature = 'tracker:check-for-update';

    protected $description = 'Ask pqc-tracker.com for the latest PQC Tracker version';

    public function handle(CheckForUpdate $check): int
    {
        $latest = $check->handle(Actor::system(Channel::Scheduler, 'tracker:check-for-update'));
        $this->info($latest === null ? 'No version found.' : "The latest version is {$latest}.");

        return self::SUCCESS;
    }
}
