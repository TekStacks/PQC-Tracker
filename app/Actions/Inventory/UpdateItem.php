<?php

namespace App\Actions\Inventory;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Exceptions\ActionRefused;
use App\Models\Item;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\ItemRules;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Saves an item's fields, scan fields included, against the version the person opened. Saving the same values writes
 * nothing.
 */
class UpdateItem extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @param  array<string, mixed>  $data  the fields in Item::FIELDS; anything else is ignored
     * @param  int  $version  the item's version when the person opened it
     * @return bool whether it changed
     *
     * @throws AuthorizationException without items.edit
     * @throws ValidationException
     * @throws ActionRefused when the item changed since that version, or another active item has the host and port
     */
    public function handle(Actor $actor, Item $item, array $data, int $version): bool
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'items.edit'));

        $valid = ItemRules::validate($data, $item);

        return $this->transaction(function () use ($actor, $item, $valid, $version): bool {
            $item->refresh();

            if ($item->version !== $version) {
                throw new ActionRefused('Someone changed this item since you opened it.');
            }

            $before = $item->auditValues();
            $item->forceFill($valid);
            $after = $item->auditValues();
            $changed = array_keys(array_filter($after, fn (mixed $value, string $field): bool => $value !== $before[$field], ARRAY_FILTER_USE_BOTH));

            if ($changed === []) {
                return false;
            }

            KeepsHostPortUnique::check($item->host, $item->port, $item);

            // Claims the version in one statement, so of two saves from the same version only one lands.
            $claimed = Item::query()->whereKey($item->getKey())->where('version', $version)->update(['version' => $version + 1]);

            if ($claimed === 0) {
                throw new ActionRefused('Someone changed this item since you opened it.');
            }

            $item->forceFill(['version' => $version + 1])->save();

            $only = array_flip($changed);
            $this->record($actor, $item, 'item.updated', "Updated {$item->label()}: ".implode(', ', $changed),
                array_intersect_key($before, $only), array_intersect_key($after, $only));

            return true;
        });
    }
}
