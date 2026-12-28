<?php

namespace App\Support;

use App\Enums\VendorRole;
use App\Models\Vendor;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The fields a person sets on a vendor, how their input is cleaned, and the rules they meet. Text is trimmed and a
 * blank becomes empty.
 */
final class VendorRules
{
    /**
     * Cleans and validates the input, keeping only the fields in Vendor::FIELDS.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed> every field
     *
     * @throws ValidationException
     */
    public static function validate(array $data): array
    {
        $clean = [];

        foreach (array_keys(Vendor::FIELDS) as $field) {
            $value = $data[$field] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            $clean[$field] = $value === '' ? null : $value;
        }

        return Validator::make($clean, [
            'name' => ['required', 'string', 'max:255'],
            'role' => ['nullable', Rule::enum(VendorRole::class)],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'string', 'max:255', 'email'],
            'contract_renews_on' => ['nullable', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:20000'],
        ], [
            'name.required' => 'Enter the vendor\'s name.',
            'role.enum' => 'Choose a role from the list.',
            'contact_email.email' => 'Enter an email address such as name@example.com.',
            'date_format' => 'Enter a date as YYYY-MM-DD.',
        ])->validate();
    }
}
