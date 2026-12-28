<?php

namespace App\Support;

use App\Enums\QuestionnaireStatus;
use App\Models\Questionnaire;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The fields a person sets on a questionnaire round, how their input is cleaned, and the rules they meet. Text is
 * trimmed, a blank becomes empty, a blank status is Not sent, and hybrid ML-KEM support is yes, no or blank for not
 * known.
 */
final class QuestionnaireRules
{
    /**
     * Cleans and validates the input, keeping only the fields in Questionnaire::FIELDS.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed> every field, hybrid_ml_kem as true, false or null
     *
     * @throws ValidationException
     */
    public static function validate(array $data): array
    {
        $clean = [];

        foreach (array_keys(Questionnaire::FIELDS) as $field) {
            $value = $data[$field] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            $clean[$field] = $value === '' ? null : $value;
        }

        $clean['status'] ??= QuestionnaireStatus::NotSent->value;

        $valid = Validator::make($clean, [
            'round_label' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::enum(QuestionnaireStatus::class)],
            ...array_fill_keys(Questionnaire::DATES, ['nullable', 'date_format:Y-m-d']),
            'hybrid_ml_kem' => ['nullable', Rule::in(['yes', 'no'])],
            'summary' => ['nullable', 'string', 'max:20000'],
        ], [
            'round_label.required' => 'Enter a label for the round, such as 2026 Q4.',
            'status.enum' => 'Choose a status from the list.',
            'status.required' => 'Choose a status from the list.',
            'date_format' => 'Enter a date as YYYY-MM-DD.',
            'hybrid_ml_kem.in' => 'Choose Yes, No or Not known.',
        ])->validate();

        $valid['hybrid_ml_kem'] = match ($valid['hybrid_ml_kem']) {
            'yes' => true,
            'no' => false,
            default => null,
        };

        return $valid;
    }
}
