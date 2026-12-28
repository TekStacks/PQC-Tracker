<?php

namespace App\Support;

use App\Models\Stakeholder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The fields a person sets on a stakeholder, how their input is cleaned, and the rules they meet. Text is trimmed, a
 * blank becomes empty, the email is lower case, and the digest is on unless turned off.
 */
final class StakeholderRules
{
    /**
     * Cleans and validates the input, keeping only the fields in Stakeholder::FIELDS.
     *
     * @param  array<string, mixed>  $data
     * @param  Stakeholder|null  $ignore  the stakeholder being edited, whose own email is not a clash
     * @return array<string, mixed> every field
     *
     * @throws ValidationException
     */
    public static function validate(array $data, ?Stakeholder $ignore = null): array
    {
        $clean = [];

        foreach (['name', 'email', 'title'] as $field) {
            $value = $data[$field] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            $clean[$field] = $value === '' ? null : $value;
        }

        $clean['email'] = is_string($clean['email']) ? mb_strtolower($clean['email']) : $clean['email'];
        $clean['digest_enabled'] = filter_var($data['digest_enabled'] ?? true, FILTER_VALIDATE_BOOL);

        return Validator::make($clean, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'max:255', 'email', Rule::unique('stakeholders', 'email')->ignore($ignore?->id)],
            'title' => ['nullable', 'string', 'max:255'],
            'digest_enabled' => ['boolean'],
        ], [
            'name.required' => 'Enter the stakeholder\'s name.',
            'email.required' => 'Enter an email address such as name@example.com.',
            'email.email' => 'Enter an email address such as name@example.com.',
            'email.unique' => 'Another stakeholder already has this email.',
        ])->validate();
    }
}
