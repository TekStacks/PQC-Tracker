<?php

namespace App\Queries\Alerts;

use App\Enums\FindingStatus;
use App\Models\Finding;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\Alerts\AlertThresholds;
use App\Support\Alerts\DueAlert;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * The review queue alerts due today: one for each pending finding queued more days ago than the limit, counted in
 * whole days from the date it was queued.
 */
class DueReviewQueueAlerts
{
    use ChecksPermission;

    public const TYPE = 'review_queue_age';

    public function __construct(private Permission $permission, private AlertThresholds $thresholds) {}

    /**
     * @return list<DueAlert>
     *
     * @throws AuthorizationException without review_queue.view
     */
    public function handle(Actor $actor, CarbonImmutable $today): array
    {
        $this->ensurePermitted($this->permission->allows($actor, 'review_queue.view'));

        $days = (int) config('alerts.review_queue.pending_days');

        $findings = Finding::query()
            ->where('status', FindingStatus::Pending)
            ->where('created_at', '<', $today->subDays($days)->setTimezone(config('app.timezone')))
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        return $findings
            ->map(function (Finding $finding) use ($today, $days): DueAlert {
                $queuedOn = CarbonImmutable::parse($finding->created_at)->setTimezone($today->getTimezone())->startOfDay();

                return new DueAlert($finding, self::TYPE, (string) $days, $queuedOn->toDateString(), (int) $today->diffInDays($queuedOn, false));
            })
            ->reject(fn (DueAlert $alert): bool => $this->thresholds->wasSent($alert, $today))
            ->values()
            ->all();
    }
}
