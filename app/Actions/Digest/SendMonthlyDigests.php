<?php

namespace App\Actions\Digest;

use App\Actions\Action;
use App\Mail\MonthlyDigest;
use App\Models\Stakeholder;
use App\Queries\Digest\BuildDigest;
use App\Support\Actor\Actor;
use App\Support\Actor\ActorKind;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Queues the previous calendar month's digest to each active stakeholder with the digest on who has something to
 * read, once per month: the first run after a month ends sends it and later runs send nothing. The run's record, its
 * audit entry and the queued mail commit together, so a run that dies part way leaves the month unsent for the next
 * run. Only the system runs it.
 */
class SendMonthlyDigests extends Action
{
    public function __construct(private BuildDigest $build) {}

    /**
     * @return int the number of digests queued
     *
     * @throws AuthorizationException for anyone but the system
     */
    public function handle(Actor $actor): int
    {
        $this->guard($actor, fn (): bool => $actor->kind === ActorKind::System);

        $until = CarbonImmutable::now(config('alerts.timezone'))->startOfMonth();
        $from = $until->subMonth();
        $period = $from->format('Y-m');

        return $this->transaction(function () use ($actor, $from, $until, $period): int {
            if (! $this->claim($period)) {
                return 0;
            }

            $recipients = [];
            $failures = [];
            $stakeholders = Stakeholder::query()->whereNull('deactivated_at')->where('digest_enabled', true)->orderBy('id')->get();
            foreach ($stakeholders as $stakeholder) {
                try {
                    $digest = $this->build->handle($actor, $stakeholder, $from, $until);
                    if ($digest->isEmpty()) {
                        continue;
                    }

                    Mail::to($stakeholder->email)->queue(new MonthlyDigest($digest, period: $period, stakeholderId: $stakeholder->id));
                    $recipients[] = ['stakeholder_id' => $stakeholder->id, 'email' => $stakeholder->email];
                } catch (Throwable $e) {
                    report($e);
                    $failures[] = ['stakeholder_id' => $stakeholder->id, 'email' => $stakeholder->email, 'error' => $e->getMessage()];
                }
            }

            DB::table('digest_runs')->where('period', $period)->update([
                'finished_at' => now(),
                'recipients' => json_encode($recipients),
                'failures' => json_encode($failures),
                'updated_at' => now(),
            ]);

            $emails = count($recipients);
            $this->record($actor, null, 'digest.sent',
                "Sent {$emails} digest ".Str::plural('email', $emails).' for '.$from->format('F Y').(count($failures) > 0 ? ', '.count($failures).' failed' : ''),
                [], ['period' => $period, 'emails' => $emails, 'failures' => count($failures)]);

            return $emails;
        });
    }

    /**
     * Records the month's run as started and says whether this call recorded it. The unique period makes a second run
     * record nothing, even when both runs check before either writes.
     */
    private function claim(string $period): bool
    {
        return DB::table('digest_runs')->insertOrIgnore([
            'period' => $period,
            'started_at' => now(),
            'recipients' => '[]',
            'failures' => '[]',
            'created_at' => now(),
            'updated_at' => now(),
        ]) === 1;
    }
}
