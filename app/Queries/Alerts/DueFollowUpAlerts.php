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
 * The follow-up alerts due today: one on the follow-up date of each questionnaire round that is not Closed, for
 * vendors that are not retired.
 */
class DueFollowUpAlerts
{
    use ChecksPermission;

    public const TYPE = 'questionnaire_follow_up';

    public function __construct(private Permission $permission, private AlertThresholds $thresholds) {}

    /**
     * @return list<DueAlert>
     *
     * @throws AuthorizationException without questionnaires.view
     */
    public function handle(Actor $actor, CarbonImmutable $today): array
    {
        $this->ensurePermitted($this->permission->allows($actor, 'questionnaires.view'));

        $rounds = Questionnaire::query()
            ->with('vendor')
            ->whereHas('vendor', fn ($vendor) => $vendor->whereNull('retired_at'))
            ->where('status', '!=', QuestionnaireStatus::Closed)
            ->whereDate('follow_up_on', $today->toDateString())
            ->orderBy('id')
            ->get();

        return $rounds
            ->map(fn (Questionnaire $round): DueAlert => new DueAlert($round, self::TYPE, 'on_the_day', $today->toDateString(), 0))
            ->reject(fn (DueAlert $alert): bool => $this->thresholds->wasSent($alert, $today))
            ->values()
            ->all();
    }
}
