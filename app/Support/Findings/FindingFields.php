<?php

namespace App\Support\Findings;

use App\Enums\FindingMatch;
use App\Enums\Priority;
use App\Models\Finding;
use App\Models\Item;
use App\Support\Import\ImportPlanner;

/**
 * The fields a finding offers to accept, worked out against the item as it is now.
 *
 * A scan field that differs is offered ticked. A person's field is never overwritten: a scanned value for one the item
 * leaves empty is a suggestion, offered unticked, and one the item fills is not offered. A New finding offers every
 * value it carries, ticked. Of the scan fields an Unreachable finding offers only its scan date, tool and error, so
 * the item keeps its last good values. A New finding linked to an item offers that item's host and port first,
 * always accepted, beside the scanned ones, and its values as a Changed finding would. A scanned value a reviewer
 * dismissed for the host and port before starts unticked.
 */
final class FindingFields
{
    /** The fields a scan reports, in the item's order. */
    public const array SCAN = [
        'tls_version', 'cipher_suite', 'kex_group', 'pq_hybrid', 'cert_key_type', 'cert_key_bits', 'cert_sig_alg',
        'cert_issuer', 'cert_subject', 'cert_sans', 'cert_expires_on', 'chain_trusted', 'last_scan_on', 'scan_tool',
        'scan_error',
    ];

    /** The scan fields an Unreachable finding offers. */
    private const array UNREACHABLE = ['last_scan_on', 'scan_tool', 'scan_error'];

    /**
     * @param  array<string, mixed>  $dismissed  the values dismissed for the finding's host and port, by field
     * @return list<OfferedField> in the item's field order
     */
    public static function offered(Finding $finding, ?Item $item, array $dismissed = []): array
    {
        $scanned = self::scanned($finding->values);
        $now = $item?->auditValues();
        $offered = [];

        if ($finding->linked_item_id !== null && $item !== null) {
            $offered[] = new OfferedField('host', $now['host'], $finding->host, false, true, true);
            $offered[] = new OfferedField('port', $now['port'], $finding->port, false, true, true);
        }

        foreach (array_keys(Item::FIELDS) as $field) {
            $field = $field === 'vendor_id' ? 'vendor' : $field;

            if ($field === 'host' || $field === 'port') {
                continue;
            }

            $scan = in_array($field, self::SCAN, true);

            if ($now === null) {
                if (array_key_exists($field, $scanned)) {
                    $offered[] = new OfferedField($field, null, $scanned[$field], false, true);
                }

                continue;
            }

            if (! $scan) {
                if (array_key_exists($field, $scanned) && self::isEmpty($field, $now[$field])) {
                    $offered[] = new OfferedField($field, $now[$field], $scanned[$field], true, false);
                }

                continue;
            }

            if ($finding->match === FindingMatch::Unreachable && ! in_array($field, self::UNREACHABLE, true)) {
                continue;
            }

            // A host the scan reached has no scan error, on its own item or on a linked one.
            $reached = $field === 'scan_error' && ($finding->match === FindingMatch::Changed || $finding->linked_item_id !== null);

            if (! array_key_exists($field, $scanned) && ! $reached) {
                continue;
            }

            $value = $scanned[$field] ?? null;

            if (! ScanValues::same($field, $value, $now[$field])) {
                $quiet = array_key_exists($field, $dismissed) && ScanValues::same($field, $finding->values[$field] ?? null, $dismissed[$field]);
                $offered[] = new OfferedField($field, $now[$field], $value, false, ! $quiet);
            }
        }

        return $offered;
    }

    /**
     * The finding's values typed as the audit log records them, with the vendor by name. A value that cannot be read
     * is left out.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private static function scanned(array $values): array
    {
        $vendor = $values['vendor'] ?? null;
        unset($values['vendor']);

        [$typed] = ImportPlanner::values(array_map(fn (mixed $value): string => (string) $value, $values));

        return $vendor === null ? $typed : [...$typed, 'vendor' => (string) $vendor];
    }

    private static function isEmpty(string $field, mixed $value): bool
    {
        return $value === null || $value === '' || ($field === 'priority' && $value === Priority::Unset->value);
    }
}
