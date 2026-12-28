<?php

namespace App\Queries\Alerts;

use App\Enums\QuestionnaireStatus;
use App\Models\Questionnaire;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\Alerts\AlertThresholds;
use App\Support\Alerts\DueAlert;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * The due date alerts due today on questionnaire rounds with no received date that are not Closed, for vendors that
 * are not retired. Each threshold alerts once per due date, and an overdue round repeats on a fixed interval.
 */
class DueQuestionnaireAlerts
{
    use ChecksPermission;

    public const TYPE = 'questionnaire_due';

    public function __construct(private Permission $permission, private AlertThresholds $thresholds) {}

    /**
     * @return list<DueAlert>
     *
     * @throws AuthorizationException without questionnaires.view
     */
    public function handle(Actor $actor, CarbonImmutable $today): array
    {
        $this->ensurePermitted($this->permission->allows($actor, 'questionnaires.view'));

        /** @var list<int> $thresholds */
        $thresholds = config('alerts.questionnaire_due.thresholds');
        $repeat = (int) config('alerts.questionnaire_due.repeat_overdue_days');

        $rounds = Questionnaire::query()
            ->with('vendor')
            ->whereHas('vendor', fn ($vendor) => $vendor->whereNull('retired_at'))
            ->where('status', '!=', QuestionnaireStatus::Closed)
            ->whereNull('received_on')
            ->whereNotNull('due_on')
            ->whereDate('due_on', '<=', $today->addDays(max($thresholds))->toDateString())
            ->orderBy('due_on')
            ->orderBy('id')
            ->get();

        return $rounds
            ->map(fn (Questionnaire $round): ?DueAlert => $this->thresholds->due($round, self::TYPE, $round->due_on->toDateString(), $today, $thresholds, 'overdue', $repeat))
            ->filter()
            ->values()
            ->all();
    }
}
