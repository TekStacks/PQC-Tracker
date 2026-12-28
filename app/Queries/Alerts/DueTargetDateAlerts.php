<?php

namespace App\Queries\Alerts;

use App\Enums\RemediationStatus;
use App\Models\Item;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\Alerts\AlertThresholds;
use App\Support\Alerts\DueAlert;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * The target date alerts due today on items that are not retired, Done or Risk accepted. Each threshold alerts once
 * per target date, and a missed date repeats on a fixed interval.
 */
class DueTargetDateAlerts
{
    use ChecksPermission;

    public const TYPE = 'target_date';

    public function __construct(private Permission $permission, private AlertThresholds $thresholds) {}

    /**
     * @return list<DueAlert>
     *
     * @throws AuthorizationException without items.view
     */
    public function handle(Actor $actor, CarbonImmutable $today): array
    {
        $this->ensurePermitted($this->permission->allows($actor, 'items.view'));

        /** @var list<int> $thresholds */
        $thresholds = config('alerts.target_date.thresholds');
        $repeat = (int) config('alerts.target_date.repeat_missed_days');

        $items = Item::query()
            ->whereNull('retired_at')
            ->whereNotIn('remediation_status', [RemediationStatus::Done, RemediationStatus::RiskAccepted])
            ->whereNotNull('target_date')
            ->whereDate('target_date', '<=', $today->addDays(max($thresholds))->toDateString())
            ->orderBy('target_date')
            ->orderBy('id')
            ->get();

        return $items
            ->map(fn (Item $item): ?DueAlert => $this->thresholds->due($item, self::TYPE, $item->target_date->toDateString(), $today, $thresholds, 'missed', $repeat))
            ->filter()
            ->values()
            ->all();
    }
}
