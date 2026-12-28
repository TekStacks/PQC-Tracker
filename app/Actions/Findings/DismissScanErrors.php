<?php

namespace App\Actions\Findings;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Enums\FindingMatch;
use App\Enums\FindingStatus;
use App\Models\Finding;
use App\Models\FindingBatch;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Dismisses a batch's pending New findings that carry a scan error and are not linked to an item.
 */
class DismissScanErrors extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission, private DismissFinding $dismiss) {}

    /**
     * @return int how many were dismissed
     *
     * @throws AuthorizationException without findings.review
     */
    public function handle(Actor $actor, FindingBatch $batch): int
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'findings.review'));

        return $this->transaction(function () use ($actor, $batch): int {
            $findings = Finding::query()->where('finding_batch_id', $batch->id)->where('status', FindingStatus::Pending)->get()
                ->filter(fn (Finding $finding): bool => self::applies($finding));

            foreach ($findings as $finding) {
                $this->dismiss->handle($actor, $finding);
            }

            return $findings->count();
        });
    }

    /**
     * Whether the finding is a failed New one that this dismisses.
     */
    public static function applies(Finding $finding): bool
    {
        return $finding->match === FindingMatch::New && $finding->linked_item_id === null && filled($finding->values['scan_error'] ?? null);
    }
}
