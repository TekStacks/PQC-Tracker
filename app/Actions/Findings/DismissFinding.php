<?php

namespace App\Actions\Findings;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Enums\FindingStatus;
use App\Exceptions\ActionRefused;
use App\Models\DismissedValue;
use App\Models\Finding;
use App\Models\Item;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Dismisses a pending finding: it leaves the queue and the inventory is not changed. Its compared scan values and
 * scan error are remembered, so a scan reporting them again is not queued.
 */
class DismissFinding extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without findings.review
     * @throws ActionRefused when the finding is no longer pending
     */
    public function handle(Actor $actor, Finding $finding): void
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'findings.review'));

        $this->transaction(function () use ($actor, $finding): void {
            // Claims the finding in one statement, so of two reviews only one lands.
            $claimed = Finding::query()->whereKey($finding->getKey())->where('status', FindingStatus::Pending)->update([
                'status' => FindingStatus::Dismissed,
                'reviewed_by' => $actor->person?->getKey(),
                'reviewed_at' => now(),
            ]);

            if ($claimed === 0) {
                throw new ActionRefused('This finding is no longer waiting for review.');
            }

            $finding->refresh();
            DismissedValue::remember($finding, array_keys($finding->values));
            $subject = $finding->item_id === null ? $finding : Item::query()->findOrFail($finding->item_id);

            $this->record($actor, $subject, 'finding.dismissed',
                "Dismissed a finding from {$finding->batch->scanToken->name} for {$finding->host}:{$finding->port}", [], $finding->values);
        });
    }
}
