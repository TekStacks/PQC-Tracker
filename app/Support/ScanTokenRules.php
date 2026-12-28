<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * The fields an Admin sets on a new scan token, how their input is cleaned, and the rules they meet. Text is trimmed
 * and a blank expiry becomes null.
 */
final class ScanTokenRules
{
    /**
     * Cleans and validates the input.
     *
     * @param  array<string, mixed>  $data  name, and expires_on (Y-m-d)
     * @return array{name: string, expires_on: ?string}
     *
     * @throws ValidationException
     */
    public static function validate(array $data): array
    {
        $clean = [
            'name' => trim((string) ($data['name'] ?? '')),
            'expires_on' => trim((string) ($data['expires_on'] ?? '')) ?: null,
        ];

        return Validator::make($clean, [
            'name' => ['required', 'string', 'max:100'],
            'expires_on' => ['nullable', 'date_format:Y-m-d', 'after:today'],
        ], [
            'name.required' => 'Enter a name.',
            'expires_on.date_format' => 'Enter the expiry as a date.',
            'expires_on.after' => 'Choose an expiry after today.',
        ])->validate();
    }
}
