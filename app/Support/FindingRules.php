<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * The fields a reviewer ticks to accept a finding, held to the fields the finding offers.
 */
final class FindingRules
{
    /**
     * @param  array<string, mixed>  $data  fields: the ticked field names
     * @param  list<string>  $offered  the fields the finding offers now
     * @return list<string> the ticked fields, in the order offered
     *
     * @throws ValidationException when nothing is ticked or a ticked field is not offered
     */
    public static function validate(array $data, array $offered): array
    {
        $valid = Validator::make(['fields' => $data['fields'] ?? null], [
            'fields' => ['required', 'array', function (string $attribute, mixed $value, Closure $fail) use ($offered): void {
                foreach ($value as $field) {
                    if (! is_string($field) || ! in_array($field, $offered, true)) {
                        $fail('Choose fields this finding offers.');

                        return;
                    }
                }
            }],
        ], [
            'fields.required' => 'Tick at least one field to accept.',
            'fields.array' => 'Choose fields this finding offers.',
        ])->validate();

        return array_values(array_intersect($offered, $valid['fields']));
    }
}
