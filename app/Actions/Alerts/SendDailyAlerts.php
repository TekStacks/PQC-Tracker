<?php

namespace App\Actions\Alerts;

use App\Actions\Action;
use App\Mail\DailyAlerts;
use App\Queries\Alerts\AlertRecipients;
use App\Queries\Alerts\DueCertificateAlerts;
use App\Queries\Alerts\DueFollowUpAlerts;
use App\Queries\Alerts\DueQuestionnaireAlerts;
use App\Queries\Alerts\DueReviewQueueAlerts;
use App\Queries\Alerts\DueTargetDateAlerts;
use App\Support\Actor\Actor;
use App\Support\Actor\ActorKind;
use App\Support\Alerts\DueAlert;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Queues one email per address listing every alert due for it today, and records each alert as sent. Records and
 * queued mail commit together, so a failed run leaves nothing marked as sent. Only the system runs it.
 */
class SendDailyAlerts extends Action
{
    public function __construct(
        private DueCertificateAlerts $certificates,
        private DueTargetDateAlerts $targetDates,
        private DueQuestionnaireAlerts $questionnaires,
        private DueFollowUpAlerts $followUps,
        private DueReviewQueueAlerts $reviewQueue,
        private AlertRecipients $recipients,
    ) {}

    /**
     * @return int the number of emails queued
     *
     * @throws AuthorizationException for anyone but the system
     */
    public function handle(Actor $actor): int
    {
        $this->guard($actor, fn (): bool => $actor->kind === ActorKind::System);

        $today = CarbonImmutable::now(config('alerts.timezone'))->startOfDay();

        return $this->transaction(function () use ($actor, $today): int {
            $due = [
                ...$this->certificates->handle($actor, $today),
                ...$this->targetDates->handle($actor, $today),
                ...$this->questionnaires->handle($actor, $today),
                ...$this->followUps->handle($actor, $today),
                ...$this->reviewQueue->handle($actor, $today),
            ];
            $claimed = array_values(array_filter($due, fn (DueAlert $alert): bool => $this->claim($alert, $today)));
            $recipients = $this->recipients->handle($actor, $claimed);

            /** @var array<string, list<DueAlert>> $byAddress */
            $byAddress = [];
            foreach ($claimed as $index => $alert) {
                foreach ($recipients[$index] as $address) {
                    $byAddress[$address][] = $alert;
                }
            }

            foreach ($byAddress as $address => $alerts) {
                Mail::to($address)->queue(new DailyAlerts($today, $alerts));
            }

            if ($byAddress !== []) {
                $this->recordRun($actor, count($byAddress), $claimed);
            }

            return count($byAddress);
        });
    }

    /**
     * Records the run's audit entry: how many emails went and which alerts, without any address.
     *
     * @param  list<DueAlert>  $alerts
     */
    private function recordRun(Actor $actor, int $emails, array $alerts): void
    {
        $subjects = collect($alerts)
            ->unique(fn (DueAlert $alert): string => $alert->subjectKind().':'.$alert->subject->getKey())
            ->countBy(fn (DueAlert $alert): string => $alert->subjectKind())
            ->map(fn (int $count, string $kind): string => $count.' '.Str::plural($kind, $count))
            ->values()
            ->all();

        $this->record($actor, null, 'alerts.sent', 'Sent '.$emails.' alert '.Str::plural('email', $emails).' about '.Arr::join($subjects, ', ', ' and '), [], [
            'emails' => $emails,
            'alerts' => array_map(fn (DueAlert $alert): array => [
                $alert->subjectKind() => $alert->subject->getKey(),
                'label' => $alert->mailLabel(),
                'type' => $alert->type,
                'threshold' => $alert->threshold,
                'due_on' => $alert->dueOn,
            ], $alerts),
        ]);
    }

    /**
     * Records the alert as sent today and says whether this call recorded it. The unique key makes a second run on
     * the same day record nothing, even when both runs check before either writes.
     */
    private function claim(DueAlert $alert, CarbonImmutable $today): bool
    {
        return DB::table('alerts_sent')->insertOrIgnore([
            'subject_type' => $alert->subject->getMorphClass(),
            'subject_id' => $alert->subject->getKey(),
            'type' => $alert->type,
            'threshold' => $alert->threshold,
            'due_on' => $alert->dueOn,
            'sent_on' => $today->toDateString(),
            'created_at' => now(),
        ]) === 1;
    }
}
