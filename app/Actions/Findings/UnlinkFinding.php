<?php

namespace App\Actions\Findings;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Enums\FindingStatus;
use App\Exceptions\ActionRefused;
use App\Models\Finding;
use App\Models\Item;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Takes the link off a pending New finding, so accepting it creates a new item again.
 */
class UnlinkFinding extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without findings.review
     * @throws ActionRefused when the finding is no longer pending or is not linked
     */
    public function handle(Actor $actor, Finding $finding): void
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'findings.review'));

        $this->transaction(function () use ($actor, $finding): void {
            $finding->refresh();

            if ($finding->status !== FindingStatus::Pending) {
                throw new ActionRefused('This finding is no longer waiting for review.');
            }

            if ($finding->linked_item_id === null) {
                throw new ActionRefused('This finding is not linked to an item.');
            }

            $item = Item::query()->findOrFail($finding->linked_item_id);
            $finding->forceFill(['linked_item_id' => null])->save();

            $this->record($actor, $item, 'finding.unlinked',
                "Unlinked a finding from {$finding->batch->scanToken->name} for {$finding->host}:{$finding->port} from {$item->label()}");
        });
    }
}
