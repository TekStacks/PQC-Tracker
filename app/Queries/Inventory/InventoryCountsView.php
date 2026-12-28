<?php

namespace App\Queries\Inventory;

/**
 * The dashboard's counts over the active items, each matching the items list under the same filter, and the findings
 * waiting for review.
 */
final readonly class InventoryCountsView
{
    /**
     * @param  int  $active  every active item
     * @param  array<string, int>  $byPriority  keyed by priority value, in the priorities' order
     * @param  array<string, int>  $byStatus  keyed by remediation status value, in the statuses' order
     * @param  int  $pqHybrid  items whose PQ hybrid text starts with Yes
     * @param  array<string|int, int>  $expiry  keyed by expiry window: expired, then expiring within 30, 60 and 90 days
     * @param  int  $overdue  items past their target date that are not Done or Risk accepted
     * @param  int  $pendingFindings  findings waiting for review
     */
    public function __construct(
        public int $active,
        public array $byPriority,
        public array $byStatus,
        public int $pqHybrid,
        public array $expiry,
        public int $overdue,
        public int $pendingFindings,
    ) {}

    /**
     * The share of active items with PQ hybrid key exchange as a whole percent; null without active items.
     */
    public function pqHybridPercent(): ?int
    {
        return $this->active === 0 ? null : (int) round($this->pqHybrid * 100 / $this->active);
    }
}
