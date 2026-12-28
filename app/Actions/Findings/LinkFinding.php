<?php

namespace App\Actions\Findings;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Actions\Inventory\KeepsHostPortUnique;
use App\Enums\FindingMatch;
use App\Enums\FindingStatus;
use App\Exceptions\ActionRefused;
use App\Models\Finding;
use App\Models\Item;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\FindingLinkRules;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Links a pending New finding to an existing item that no other pending finding is linked to. The item keeps its
 * values until the finding is accepted, when it takes the scanned host and port with the ticked fields.
 */
class LinkFinding extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @param  array<string, mixed>  $data  item: the chosen item's id
     * @return Item the item the finding is linked to
     *
     * @throws AuthorizationException without findings.review
     * @throws ValidationException when the item is not an active item
     * @throws ActionRefused when the finding is no longer pending or is not New, another active item has the scanned
     *                       host and port, or another pending finding is linked to the item
     */
    public function handle(Actor $actor, Finding $finding, array $data): Item
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'findings.review'));

        $id = FindingLinkRules::validate($data);

        return $this->transaction(function () use ($actor, $finding, $id): Item {
            $finding->refresh();

            if ($finding->status !== FindingStatus::Pending) {
                throw new ActionRefused('This finding is no longer waiting for review.');
            }

            if ($finding->match !== FindingMatch::New) {
                throw new ActionRefused('Only a New finding can be linked to an item.');
            }

            $item = Item::query()->whereNull('retired_at')->findOrFail($id);
            KeepsHostPortUnique::check($finding->host, $finding->port, $item);

            $claimed = Finding::query()->where('status', FindingStatus::Pending)->where('linked_item_id', $item->id)
                ->whereKeyNot($finding->getKey())->first();

            if ($claimed !== null) {
                throw new ActionRefused("The finding for {$claimed->host}:{$claimed->port} is already linked to {$item->label()}. Unlink it or review it first.");
            }

            $finding->forceFill(['linked_item_id' => $item->id])->save();

            $this->record($actor, $item, 'finding.linked',
                "Linked a finding from {$finding->batch->scanToken->name} for {$finding->host}:{$finding->port} to {$item->label()}",
                ['host' => $item->host, 'port' => $item->port], ['host' => $finding->host, 'port' => $finding->port]);

            return $item;
        });
    }
}
