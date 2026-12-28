<?php

namespace App\Actions\Inventory;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\Item;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\ItemRules;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Sets priority, remediation status or target date on many items at once, all or nothing, with an audit entry per
 * item that changed. Bulk Risk accepted writes its one note on every item. A page open on a changed item is refused
 * on its next save.
 */
class BulkUpdateItems extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @param  array<int, mixed>  $ids  the selected items' ids
     * @param  array<string, mixed>  $changes  priority, remediation_status, target_date and remediation_notes; a blank is left alone
     * @return int how many items changed
     *
     * @throws AuthorizationException without items.edit
     * @throws ValidationException when a value is invalid or nothing is set
     */
    public function handle(Actor $actor, array $ids, array $changes): int
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'items.edit'));

        $valid = ItemRules::validateBulk($changes);

        return $this->transaction(function () use ($actor, $ids, $valid): int {
            $count = 0;

            foreach (Item::query()->whereKey(SelectedItems::ids($ids))->orderBy('id')->get() as $item) {
                $before = $item->auditValues();
                $item->forceFill($valid);
                $after = $item->auditValues();
                $changed = array_keys(array_filter($after, fn (mixed $value, string $field): bool => $value !== $before[$field], ARRAY_FILTER_USE_BOTH));

                if ($changed === []) {
                    continue;
                }

                $item->forceFill(['version' => $item->version + 1])->save();

                $only = array_flip($changed);
                $this->record($actor, $item, 'item.updated', "Updated {$item->label()}: ".implode(', ', $changed),
                    array_intersect_key($before, $only), array_intersect_key($after, $only));
                $count++;
            }

            return $count;
        });
    }
}
