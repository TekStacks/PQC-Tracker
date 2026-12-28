<?php

namespace App\Actions\Inventory;

/**
 * The item ids a bulk action was sent, as the browser sends them.
 */
final class SelectedItems
{
    /**
     * @param  array<int, mixed>  $ids
     * @return list<int> the positive whole numbers among them, once each
     */
    public static function ids(array $ids): array
    {
        return array_values(array_unique(array_filter(
            array_map(fn (mixed $id): int => is_int($id) || (is_string($id) && ctype_digit($id)) ? (int) $id : 0, $ids),
            fn (int $id): bool => $id > 0,
        )));
    }
}
