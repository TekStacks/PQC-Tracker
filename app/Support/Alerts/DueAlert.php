<?php

namespace App\Support\Alerts;

use App\Models\Finding;
use App\Models\Item;
use App\Models\Questionnaire;

/**
 * One alert due today on an item, a questionnaire round or a finding: its type, the threshold reached, the date it is
 * measured from and the days from today to that date.
 */
final readonly class DueAlert
{
    /**
     * @param  string  $threshold  the days threshold reached, or a name such as `missed` or `on_the_day`
     * @param  string  $dueOn  the date the alert is measured from, as YYYY-MM-DD: the due, target, expiry or follow-up
     *                         date, or for a finding the date it was queued
     * @param  int  $days  days from today to that date, negative once it has passed
     */
    public function __construct(
        public Item|Questionnaire|Finding $subject,
        public string $type,
        public string $threshold,
        public string $dueOn,
        public int $days,
    ) {}

    /**
     * What the mail calls the subject: an item's system name, else its number; a round by its vendor and label; a
     * finding by its number. Never a host.
     */
    public function mailLabel(): string
    {
        return match (true) {
            $this->subject instanceof Item => $this->subject->system_name ?? "Item #{$this->subject->id}",
            $this->subject instanceof Questionnaire => "{$this->subject->vendor->name}, {$this->subject->round_label}",
            $this->subject instanceof Finding => "Finding #{$this->subject->id}",
        };
    }

    /**
     * The tracker page that shows the subject.
     */
    public function url(): string
    {
        return match (true) {
            $this->subject instanceof Item => route('items.show', $this->subject->id),
            $this->subject instanceof Questionnaire => route('vendors.show', $this->subject->vendor_id),
            $this->subject instanceof Finding => route('review-queue'),
        };
    }

    /**
     * The kind of subject, as the run's audit entry names it.
     */
    public function subjectKind(): string
    {
        return match (true) {
            $this->subject instanceof Item => 'item',
            $this->subject instanceof Questionnaire => 'questionnaire',
            $this->subject instanceof Finding => 'finding',
        };
    }
}
