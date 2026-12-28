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
 * Creates an item by hand. First seen is its scan date, else today.
 */
class CreateItem extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @param  array<string, mixed>  $data  the fields in Item::FIELDS; anything else is ignored
     *
     * @throws AuthorizationException without items.edit
     * @throws ValidationException
     * @throws ActionRefused when another active item has the host and port
     */
    public function handle(Actor $actor, array $data): Item
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'items.edit'));

        $valid = ItemRules::validate($data);

        return $this->transaction(function () use ($actor, $valid): Item {
            KeepsHostPortUnique::check($valid['host'], $valid['port']);

            $item = new Item;
            $item->forceFill([...$valid, 'first_seen_on' => $valid['last_scan_on'] ?? now()->toDateString()])->save();

            $this->record($actor, $item, 'item.created', "Created {$item->label()}", [],
                array_filter($item->auditValues(), fn (mixed $value): bool => $value !== null));

            return $item;
        });
    }
}
