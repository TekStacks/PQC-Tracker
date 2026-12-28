<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The item a reviewer links a finding to: an active item.
 */
final class FindingLinkRules
{
    /**
     * @param  array<string, mixed>  $data  item: the chosen item's id
     * @return int the item's id
     *
     * @throws ValidationException under `item` when it is not an active item
     */
    public static function validate(array $data): int
    {
        $valid = Validator::make(['item' => $data['item'] ?? null], [
            'item' => ['required', 'integer', Rule::exists('items', 'id')->where(fn (Builder $query) => $query->whereNull('retired_at'))],
        ], [
            'item.*' => 'Choose an active item.',
        ])->validate();

        return (int) $valid['item'];
    }
}
