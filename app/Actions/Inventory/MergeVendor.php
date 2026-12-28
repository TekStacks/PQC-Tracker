<?php

namespace App\Actions\Inventory;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Exceptions\ActionRefused;
use App\Models\Item;
use App\Models\Questionnaire;
use App\Models\Vendor;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;

/**
 * Merges one vendor into another: every item of the first, retired ones included, and every questionnaire round move
 * to the second, and the first is retired with its check flag cleared. Each moved item and round gets its own audit
 * entry, and each item a new version, so a page opened on it before the merge cannot save over the move. Each
 * stakeholder of the first not already on the second is assigned to it with an audit entry; the first keeps its own.
 */
class MergeVendor extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @param  Vendor  $from  the vendor that goes away
     * @param  Vendor  $into  the vendor that keeps the items
     *
     * @throws AuthorizationException without vendors.edit
     * @throws ActionRefused when the vendors are the same, or either one is retired
     */
    public function handle(Actor $actor, Vendor $from, Vendor $into): void
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'vendors.edit'));

        $this->transaction(function () use ($actor, $from, $into): void {
            $from->refresh();
            $into->refresh();

            if ($from->is($into)) {
                throw new ActionRefused("Choose another vendor to merge {$from->name} into.");
            }

            if ($from->retired_at !== null) {
                throw new ActionRefused("{$from->name} is already retired.");
            }

            if ($into->retired_at !== null) {
                throw new ActionRefused("{$into->name} is retired. Restore it before merging into it.");
            }

            $moved = [];

            foreach ($from->items()->orderBy('id')->get() as $item) {
                /** @var Item $item */
                $item->forceFill(['vendor_id' => $into->id, 'version' => $item->version + 1])->save();
                $moved[] = $item->label();

                $this->record($actor, $item, 'item.updated', "Updated {$item->label()}: vendor, merging {$from->name} into {$into->name}",
                    ['vendor' => $from->name], ['vendor' => $into->name]);
            }

            foreach ($from->questionnaires()->orderBy('id')->get() as $round) {
                /** @var Questionnaire $round */
                $round->forceFill(['vendor_id' => $into->id])->save();

                $this->record($actor, $round, 'questionnaire.updated',
                    "Updated questionnaire round {$round->round_label} for {$into->name}: vendor, merging {$from->name} into {$into->name}",
                    ['vendor' => $from->name], ['vendor' => $into->name]);
            }

            $carried = $from->stakeholders()->whereKeyNot($into->stakeholders()->pluck('stakeholders.id'))
                ->orderByRaw('lower(stakeholders.name)')->orderBy('stakeholders.email')->get();

            foreach ($carried as $stakeholder) {
                $into->stakeholders()->attach($stakeholder->id);

                $this->record($actor, $into, 'stakeholder.assigned', "Assigned {$stakeholder->name} to {$into->name}, merging {$from->name} into {$into->name}",
                    [], ['stakeholder' => $stakeholder->name, 'stakeholder_id' => $stakeholder->id]);
            }

            $before = ['needs_check' => $from->needs_check, 'retired_at' => null];
            $from->forceFill(['needs_check' => false, 'retired_at' => now(), 'version' => $from->version + 1])->save();
            sort($moved);

            $this->record($actor, $from, 'vendor.merged',
                "Merged vendor {$from->name} into {$into->name}, moving ".count($moved).' '.Str::plural('item', count($moved)),
                $before,
                ['needs_check' => false, 'retired_at' => $from->retired_at->toDateString(), 'merged_into' => $into->name, 'moved_items' => $moved]);
        });
    }
}
