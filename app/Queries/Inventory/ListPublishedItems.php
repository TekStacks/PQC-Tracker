<?php

namespace App\Queries\Inventory;

use App\Models\Item;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\PublishedFields;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;

/**
 * The published view's list: published items that are not retired, with the visible fields only, searched and sorted
 * on those fields alone.
 */
class ListPublishedItems
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @param  string|null  $search  part of a visible text field or, when the vendor is visible, its name
     * @param  string|null  $sort  a visible field; any other value keeps the default order
     * @return Collection<int, PublishedItem>
     *
     * @throws AuthorizationException without published.view
     */
    public function handle(Actor $actor, ?string $search = null, ?string $sort = null, bool $descending = false): Collection
    {
        $this->ensurePermitted($this->permission->allows($actor, 'published.view'));

        $visible = PublishedFields::visible();
        $query = PublishedItems::query($visible);

        if ($search !== null && trim($search) !== '') {
            PublishedItems::search($query, $visible, trim($search));
        }
        PublishedItems::sort($query, $visible, $sort, $descending);

        return $query->get()->toBase()->map(fn (Item $item): PublishedItem => PublishedItems::present($item, $visible))->values();
    }
}
