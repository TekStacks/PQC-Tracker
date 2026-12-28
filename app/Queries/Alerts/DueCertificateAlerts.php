<?php

namespace App\Queries\Alerts;

use App\Models\Item;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\Alerts\AlertThresholds;
use App\Support\Alerts\DueAlert;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * The certificate expiry alerts due today on items that are not retired, whatever their remediation status. Each
 * threshold alerts once per expiry date, only the nearest one reached counts, and an expired certificate repeats on a
 * fixed interval.
 */
class DueCertificateAlerts
{
    use ChecksPermission;

    public const TYPE = 'certificate_expiry';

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
        $thresholds = config('alerts.certificate_expiry.thresholds');
        $repeat = (int) config('alerts.certificate_expiry.repeat_expired_days');

        $items = Item::query()
            ->whereNull('retired_at')
            ->whereNotNull('cert_expires_on')
            ->whereDate('cert_expires_on', '<=', $today->addDays(max($thresholds))->toDateString())
            ->orderBy('cert_expires_on')
            ->orderBy('id')
            ->get();

        return $items
            ->map(fn (Item $item): ?DueAlert => $this->thresholds->due($item, self::TYPE, $item->cert_expires_on->toDateString(), $today, $thresholds, 'expired', $repeat))
            ->filter()
            ->values()
            ->all();
    }
}
