<?php

namespace App\Console\Commands;

use App\Actions\Digest\SendMonthlyDigests;
use App\Support\Actor\Actor;
use App\Support\Actor\Channel;
use Illuminate\Console\Command;

/**
 * Queues the previous month's digests, acting as the scheduler.
 */
class SendDigest extends Command
{
    protected $signature = 'tracker:send-digest';

    protected $description = "Email each stakeholder last month's digest, once per month";

    public function handle(SendMonthlyDigests $send): int
    {
        $this->info('Queued '.$send->handle(Actor::system(Channel::Scheduler, 'tracker:send-digest')).' digest email(s).');

        return self::SUCCESS;
    }
}
