<?php

namespace App\Support\Findings;

use App\Models\Item;
use App\Support\Import\ImportPlanner;

/**
 * Reads a posted row into a ScannedRow. Keys match the workbook's headers ignoring case and whitespace; unknown keys stay
 * in the raw row only. A blank cell, or one saying the value was not tested or not reported by .NET, reports nothing.
 * A row the PowerShell script skipped as a STARTTLS port is rejected.
 */
final class ScannedRows
{
    private const array INTEGERS = ['cert_key_bits', 'secrecy_years'];

    private const array DATES = ['cert_expires_on', 'last_scan_on'];

    private const array LONG_TEXT = ['cert_sans', 'notes', 'scan_error', 'remediation_notes'];

    /**
     * @param  int  $row  the row's position in the posted array, from 1
     * @return ScannedRow|string the row, or why it is rejected
     */
    public static function read(int $row, mixed $raw): ScannedRow|string
    {
        if (! is_array($raw) || ($raw !== [] && array_is_list($raw))) {
            return 'The row is not an object keyed by column names.';
        }

        $headers = ImportPlanner::headers();
        $cells = [];

        foreach ($raw as $key => $cell) {
            $field = $headers[ImportPlanner::normalize((string) $key)] ?? null;

            if ($field === null || isset($cells[$field])) {
                continue;
            }

            if (! is_scalar($cell) && $cell !== null) {
                return "{$key} is not a single value.";
            }

            $text = trim((string) $cell);

            if (self::reported($text)) {
                $cells[$field] = $text;
            }
        }

        $host = rtrim(mb_strtolower($cells['host'] ?? ''), '.');

        if ($host === '') {
            return 'The row has no Host.';
        }

        $port = $cells['port'] ?? '443';

        if (! ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) {
            return "Port \"{$port}\" is not a port from 1 to 65535.";
        }

        if (str_starts_with($cells['scan_error'] ?? '', 'STARTTLS port, skipped')) {
            return 'A STARTTLS port the PowerShell script skipped.';
        }

        foreach ($cells as $field => $text) {
            $max = in_array($field, self::LONG_TEXT, true) ? 20000 : 255;

            if (mb_strlen($text) > $max) {
                return Item::FIELDS[$field]." is over {$max} characters.";
            }
        }

        unset($cells['host'], $cells['port']);

        return new ScannedRow($row, $host, (int) $port, $raw, self::values($cells));
    }

    /**
     * @param  array<string, string>  $cells
     * @return array<string, mixed>
     */
    private static function values(array $cells): array
    {
        $values = [];

        foreach ($cells as $field => $text) {
            $value = match (true) {
                in_array($field, self::INTEGERS, true) => ctype_digit($text) ? (int) $text : null,
                in_array($field, self::DATES, true) => self::date($text),
                $field === 'vendor_id' => null,
                default => $text,
            };

            if ($field === 'vendor_id') {
                $values['vendor'] = $text;
            } elseif ($value !== null) {
                $values[$field] = $value;
            }
        }

        return $values;
    }

    private static function reported(string $text): bool
    {
        $lower = mb_strtolower($text);

        return $text !== '' && ! str_starts_with($lower, 'not tested') && ! str_contains($lower, 'not reported by .net');
    }

    private static function date(string $text): ?string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $text, $m) !== 1) {
            return null;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $text : null;
    }
}
