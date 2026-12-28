<?php

namespace App\Support\Alerts;

use App\Models\Finding;
use App\Models\Item;
use App\Models\Questionnaire;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Picks the alert a dated subject is due today, if any. Before the date only the nearest threshold reached counts and
 * each alerts once per date; once the date has passed the alert repeats on a fixed interval. A changed date starts
 * over.
 */
class AlertThresholds
{
    /**
     * @param  string  $dueOn  the date counted down to, as YYYY-MM-DD
     * @param  list<int>  $thresholds  days before the date that each alert once
     * @param  string  $passed  the threshold named once the date has passed
     * @param  int  $repeatDays  days between alerts once the date has passed
     */
    public function due(Item|Questionnaire|Finding $subject, string $type, string $dueOn, CarbonImmutable $today, array $thresholds, string $passed, int $repeatDays): ?DueAlert
    {
        sort($thresholds);
        $days = (int) $today->diffInDays(CarbonImmutable::parse($dueOn, $today->getTimezone()), false);

        if ($days < 0) {
            $alert = new DueAlert($subject, $type, $passed, $dueOn, $days);

            return $this->wasSent($alert, $today, $repeatDays) ? null : $alert;
        }

        $threshold = collect($thresholds)->first(fn (int $threshold): bool => $days <= $threshold);
        if ($threshold === null) {
            return null;
        }

        $alert = new DueAlert($subject, $type, (string) $threshold, $dueOn, $days);

        return $this->wasSent($alert, $today) ? null : $alert;
    }

    /**
     * Whether the alert was sent for its due date, or within the last days given when repeats are counted.
     *
     * @param  int|null  $withinDays  null counts a send on any day
     */
    public function wasSent(DueAlert $alert, CarbonImmutable $today, ?int $withinDays = null): bool
    {
        return DB::table('alerts_sent')
            ->where('subject_type', $alert->subject->getMorphClass())
            ->where('subject_id', $alert->subject->getKey())
            ->where('type', $alert->type)
            ->where('threshold', $alert->threshold)
            ->where('due_on', $alert->dueOn)
            ->when($withinDays !== null, fn ($query) => $query->where('sent_on', '>', $today->subDays($withinDays)->toDateString()))
            ->exists();
    }
}
