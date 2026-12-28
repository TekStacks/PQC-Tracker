<?php

namespace App\Support;

use App\Enums\Priority;
use App\Enums\RemediationStatus;
use App\Models\Item;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Shows an item's field values, as the audit log records them, the way people read them: labels for priority and
 * remediation status, Yes or No for Vendor-run, and dates as "Mar 31, 2027".
 */
final class ItemValues
{
    private const array DATES = ['cert_expires_on', 'last_scan_on', 'target_date', 'first_seen_on'];

    /**
     * The label of a field; `vendor` is the vendor's name.
     */
    public static function label(string $field): string
    {
        return match ($field) {
            'vendor' => 'Vendor',
            'first_seen_on' => 'First seen',
            default => Item::FIELDS[$field] ?? Str::headline($field),
        };
    }

    public static function format(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return match (true) {
            $field === 'priority' => Priority::tryFrom((string) $value)?->label() ?? (string) $value,
            $field === 'remediation_status' => RemediationStatus::tryFrom((string) $value)?->label() ?? (string) $value,
            $field === 'vendor_run' => $value ? 'Yes' : 'No',
            in_array($field, self::DATES, true) => Carbon::parse((string) $value)->format('M j, Y'),
            is_bool($value) => $value ? 'Yes' : 'No',
            is_array($value) => (string) json_encode($value),
            default => (string) $value,
        };
    }
}
