<?php

namespace App\Livewire\Forms;

use App\Models\Item;
use BackedEnum;
use Carbon\CarbonInterface;
use Livewire\Form;

/**
 * The item fields as a person edits them, grouped into the item page's Scan, Ownership and Remediation sections.
 * Every value is text here; the actions clean and type it.
 */
class ItemForm extends Form
{
    /**
     * The fields each section holds, in order.
     *
     * @var array<string, list<string>>
     */
    public const array SECTIONS = [
        'Scan' => [
            'host', 'port', 'tls_version', 'cipher_suite', 'kex_group', 'pq_hybrid', 'cert_key_type', 'cert_key_bits',
            'cert_sig_alg', 'cert_issuer', 'cert_subject', 'cert_sans', 'cert_expires_on', 'chain_trusted',
            'last_scan_on', 'scan_tool', 'scan_error',
        ],
        'Ownership' => ['system_name', 'owner', 'vendor_id', 'vendor_run', 'protects', 'secrecy_years', 'who_can_change'],
        'Remediation' => ['priority', 'remediation_status', 'target_date', 'remediation_notes', 'notes'],
    ];

    public string $system_name = '';

    public string $host = '';

    public string $port = '';

    public string $owner = '';

    public string $vendor_id = '';

    public string $vendor_run = '';

    public string $protects = '';

    public string $tls_version = '';

    public string $cipher_suite = '';

    public string $kex_group = '';

    public string $pq_hybrid = '';

    public string $cert_key_type = '';

    public string $cert_key_bits = '';

    public string $cert_sig_alg = '';

    public string $cert_issuer = '';

    public string $cert_subject = '';

    public string $cert_sans = '';

    public string $cert_expires_on = '';

    public string $chain_trusted = '';

    public string $secrecy_years = '';

    public string $who_can_change = '';

    public string $priority = 'unset';

    public string $notes = '';

    public string $last_scan_on = '';

    public string $scan_tool = '';

    public string $scan_error = '';

    public string $remediation_status = 'not_started';

    public string $target_date = '';

    public string $remediation_notes = '';

    /**
     * Sets every field from the item as saved.
     */
    public function fillFrom(Item $item): void
    {
        foreach (array_keys(Item::FIELDS) as $field) {
            $value = $item->getAttribute($field);

            $this->{$field} = match (true) {
                $value === null => '',
                $value instanceof BackedEnum => (string) $value->value,
                $value instanceof CarbonInterface => $value->toDateString(),
                is_bool($value) => $value ? '1' : '0',
                default => (string) $value,
            };
        }
    }
}
