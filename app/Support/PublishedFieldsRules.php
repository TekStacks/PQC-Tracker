<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * The fields an Admin chooses for the published view, and the rules they meet: at least one, each a published field
 * choice.
 */
final class PublishedFieldsRules
{
    /**
     * Validates the chosen fields.
     *
     * @param  array<int, mixed>  $fields
     * @return list<string> the fields once each, in the order of the choices
     *
     * @throws ValidationException under `fields` when none is given or one is not a choice
     */
    public static function validate(array $fields): array
    {
        Validator::make(['fields' => $fields], [
            'fields' => ['required', function (string $attribute, mixed $value, Closure $fail): void {
                foreach ($value as $field) {
                    if (! is_string($field) || ! array_key_exists($field, PublishedFields::choices())) {
                        $fail('Choose only fields from the list.');

                        return;
                    }
                }
            }],
        ], [
            'fields.required' => 'Choose at least one field.',
        ])->validate();

        return PublishedFields::normalize($fields);
    }
}
