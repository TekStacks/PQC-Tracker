<?php

namespace App\Queries\Inventory;

use App\Enums\FindingStatus;
use App\Enums\Priority;
use App\Enums\RemediationStatus;
use App\Models\Finding;
use App\Models\Item;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Counts the active items for the dashboard: by priority, by remediation status, with PQ hybrid, by expiry window
 * and overdue, and the findings waiting for review.
 */
class InventoryCounts
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without dashboard.view
     */
    public function handle(Actor $actor): InventoryCountsView
    {
        $this->ensurePermitted($this->permission->allows($actor, 'dashboard.view'));

        $active = Item::query()->whereNull('retired_at');
        $today = today()->toDateString();
        $within = fn (int $days): int => (clone $active)
            ->whereDate('cert_expires_on', '>=', $today)
            ->whereDate('cert_expires_on', '<=', today()->addDays($days)->toDateString())
            ->count();
        $tally = fn (string $column, array $cases): array => collect($cases)
            ->mapWithKeys(fn (Priority|RemediationStatus $case): array => [$case->value => 0])
            ->merge((clone $active)->toBase()->selectRaw("{$column} as value, count(*) as total")->groupBy($column)->pluck('total', 'value')->map(fn (mixed $total): int => (int) $total))
            ->only(array_map(fn (Priority|RemediationStatus $case): string => $case->value, $cases))
            ->all();

        return new InventoryCountsView(
            active: (clone $active)->count(),
            byPriority: $tally('priority', Priority::cases()),
            byStatus: $tally('remediation_status', RemediationStatus::cases()),
            pqHybrid: (clone $active)->whereRaw("substr(pq_hybrid, 1, 3) = 'Yes'")->count(),
            expiry: [
                'expired' => (clone $active)->whereDate('cert_expires_on', '<', $today)->count(),
                '30' => $within(30),
                '60' => $within(60),
                '90' => $within(90),
            ],
            overdue: (clone $active)
                ->whereDate('target_date', '<', $today)
                ->whereNotIn('remediation_status', [RemediationStatus::Done, RemediationStatus::RiskAccepted])
                ->count(),
            pendingFindings: Finding::query()->where('status', FindingStatus::Pending)->count(),
        );
    }
}
