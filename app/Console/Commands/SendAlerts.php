<?php

namespace App\Console\Commands;

use App\Actions\Alerts\SendDailyAlerts;
use App\Support\Actor\Actor;
use App\Support\Actor\Channel;
use Illuminate\Console\Command;

/**
 * Queues today's alert emails, one per address, acting as the scheduler.
 */
class SendAlerts extends Command
{
    protected $signature = 'tracker:send-alerts';

    protected $description = 'Email each recipient one message listing the alerts due today';

    public function handle(SendDailyAlerts $send): int
    {
        $this->info('Queued '.$send->handle(Actor::system(Channel::Scheduler, 'tracker:send-alerts')).' alert email(s).');

        return self::SUCCESS;
    }
}
