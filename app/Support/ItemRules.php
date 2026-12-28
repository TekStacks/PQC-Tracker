<?php

namespace App\Support;

use App\Enums\Priority;
use App\Enums\RemediationStatus;
use App\Models\Item;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The fields a person sets on an item, how their input is cleaned, and the rules they meet. Text is trimmed and a
 * blank becomes empty; the host is stored lowercase and a blank port is 443.
 */
final class ItemRules
{
    private const array TEXT = [
        'system_name', 'host', 'owner', 'protects', 'tls_version', 'cipher_suite', 'kex_group', 'pq_hybrid',
        'cert_key_type', 'cert_sig_alg', 'cert_issuer', 'cert_subject', 'chain_trusted', 'who_can_change', 'scan_tool',
    ];

    private const array LONG_TEXT = ['cert_sans', 'notes', 'scan_error', 'remediation_notes'];

    private const array DATES = ['cert_expires_on', 'last_scan_on', 'target_date'];

    /** The fields a bulk change sets. */
    private const array BULK = ['priority', 'remediation_status', 'target_date', 'remediation_notes'];

    /**
     * Cleans and validates the input, keeping only the fields in Item::FIELDS.
     *
     * @param  array<string, mixed>  $data
     * @param  Item|null  $item  the item being saved, whose own vendor stays allowed once retired
     * @return array<string, mixed> every field, typed for the model
     *
     * @throws ValidationException
     */
    public static function validate(array $data, ?Item $item = null): array
    {
        $clean = [];

        foreach (array_keys(Item::FIELDS) as $field) {
            $value = $data[$field] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            $clean[$field] = $value === '' ? null : $value;
        }

        $clean['host'] = $clean['host'] === null ? null : Str::lower((string) $clean['host']);
        $clean['port'] ??= 443;
        $clean['priority'] ??= Priority::Unset->value;
        $clean['remediation_status'] ??= RemediationStatus::NotStarted->value;

        $valid = Validator::make($clean, self::rules($item), self::messages())->validate();

        foreach (['port', 'vendor_id', 'cert_key_bits', 'secrecy_years'] as $field) {
            $valid[$field] = $valid[$field] === null ? null : (int) $valid[$field];
        }

        $valid['vendor_run'] = $valid['vendor_run'] === null ? null : filter_var($valid['vendor_run'], FILTER_VALIDATE_BOOLEAN);

        return $valid;
    }

    /**
     * Cleans and validates a bulk change. A blank field is left alone, and remediation notes are kept only with Risk
     * accepted, which needs them.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed> only the fields to set
     *
     * @throws ValidationException when a value is invalid or nothing is set
     */
    public static function validateBulk(array $data): array
    {
        $clean = [];

        foreach (self::BULK as $field) {
            $value = $data[$field] ?? null;
            $value = is_string($value) ? trim($value) : $value;

            if ($value !== null && $value !== '') {
                $clean[$field] = $value;
            }
        }

        if (($clean['remediation_status'] ?? null) !== RemediationStatus::RiskAccepted->value) {
            unset($clean['remediation_notes']);
        }

        if ($clean === []) {
            throw ValidationException::withMessages(['changes' => 'Choose a priority, remediation status or target date to set.']);
        }

        $rules = array_intersect_key(self::rules(null), $clean + ['remediation_notes' => true]);

        return Validator::make($clean, $rules, self::messages())->validate();
    }

    /**
     * @return array<string, list<mixed>>
     */
    private static function rules(?Item $item): array
    {
        $rules = [
            'system_name' => ['nullable', 'string', 'max:255', 'required_without:host'],
            'host' => ['nullable', 'string', 'max:255', 'not_regex:/\s/'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'vendor_id' => ['nullable', 'integer', Rule::exists('vendors', 'id')->where(fn (Builder $query) => $query
                ->whereNull('retired_at')
                ->when($item?->vendor_id, fn (Builder $query, int $id) => $query->orWhere('id', $id)))],
            'vendor_run' => ['nullable', 'boolean'],
            'cert_key_bits' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'secrecy_years' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'priority' => ['required', Rule::enum(Priority::class)],
            'remediation_status' => ['required', Rule::enum(RemediationStatus::class)],
        ];

        foreach (self::TEXT as $field) {
            $rules[$field] ??= ['nullable', 'string', 'max:255'];
        }

        foreach (self::LONG_TEXT as $field) {
            $rules[$field] = ['nullable', 'string', 'max:20000'];
        }

        foreach (self::DATES as $field) {
            $rules[$field] = ['nullable', 'date_format:Y-m-d'];
        }

        $rules['remediation_notes'][] = 'required_if:remediation_status,'.RemediationStatus::RiskAccepted->value;

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    private static function messages(): array
    {
        return [
            'system_name.required_without' => 'Enter a system or a host.',
            'host.not_regex' => 'A host has no spaces.',
            'port.integer' => 'Enter a port from 1 to 65535.',
            'port.between' => 'Enter a port from 1 to 65535.',
            'vendor_id.exists' => 'Choose a vendor from the list.',
            'priority.enum' => 'Choose a priority from the list.',
            'remediation_status.enum' => 'Choose a remediation status from the list.',
            'remediation_notes.required_if' => 'Risk accepted needs remediation notes saying why.',
            'date_format' => 'Enter a date as YYYY-MM-DD.',
        ];
    }
}
