<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\RemediationStatus;
use BackedEnum;
use Carbon\CarbonInterface;
use Database\Factories\ItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * One certificate or crypto use: the workbook's columns plus how its remediation stands. A retired item is kept but
 * no longer counts for its host and port.
 */
class Item extends Model
{
    /** @use HasFactory<ItemFactory> */
    use HasFactory;

    /**
     * The fields a person sets, in the workbook's column order and then the tracking fields, with their labels.
     *
     * @var array<string, string>
     */
    public const array FIELDS = [
        'system_name' => 'System or endpoint',
        'host' => 'Host',
        'port' => 'Port',
        'owner' => 'Owner',
        'vendor_id' => 'Vendor',
        'vendor_run' => 'Vendor-run (Y/N)',
        'protects' => 'What it protects',
        'tls_version' => 'Protocol / TLS version',
        'cipher_suite' => 'Cipher suite',
        'kex_group' => 'Key exchange group',
        'pq_hybrid' => 'PQ hybrid key exchange',
        'cert_key_type' => 'Cert key type',
        'cert_key_bits' => 'Cert key size (bits)',
        'cert_sig_alg' => 'Cert signature algorithm',
        'cert_issuer' => 'Cert issuer',
        'cert_subject' => 'Cert subject',
        'cert_sans' => 'Cert SANs',
        'cert_expires_on' => 'Cert expiry (UTC)',
        'chain_trusted' => 'Cert chain trusted',
        'secrecy_years' => 'Data secrecy lifetime (years)',
        'who_can_change' => 'Who can change it',
        'priority' => 'Priority',
        'notes' => 'Notes',
        'last_scan_on' => 'Scan date',
        'scan_tool' => 'Scan tool',
        'scan_error' => 'Scan error',
        'remediation_status' => 'Remediation status',
        'target_date' => 'Target date',
        'remediation_notes' => 'Remediation notes',
    ];

    protected $guarded = ['id'];

    /**
     * The column defaults, so an item made in code reads the same before and after it is saved.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'port' => 443,
        'priority' => 'unset',
        'remediation_status' => 'not_started',
        'published' => false,
        'version' => 1,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'port' => 'integer',
            'vendor_run' => 'boolean',
            'cert_key_bits' => 'integer',
            'cert_expires_on' => 'date',
            'secrecy_years' => 'integer',
            'priority' => Priority::class,
            'last_scan_on' => 'date',
            'remediation_status' => RemediationStatus::class,
            'target_date' => 'date',
            'published' => 'boolean',
            'published_at' => 'datetime',
            'retired_at' => 'datetime',
            'first_seen_on' => 'date',
            'version' => 'integer',
        ];
    }

    /**
     * The stakeholders assigned to it.
     *
     * @return BelongsToMany<Stakeholder, $this>
     */
    public function stakeholders(): BelongsToMany
    {
        return $this->belongsToMany(Stakeholder::class)->withTimestamps();
    }

    /**
     * @return BelongsTo<Vendor, $this>
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * The fields as the audit log records them: enums by value, dates as YYYY-MM-DD, and the vendor by name under
     * `vendor`.
     *
     * @return array<string, mixed>
     */
    public function auditValues(): array
    {
        $values = [];

        foreach (array_keys(self::FIELDS) as $field) {
            $value = $this->getAttribute($field);

            if ($field === 'vendor_id') {
                $values['vendor'] = $value === null ? null : Vendor::query()->whereKey($value)->value('name');

                continue;
            }

            $values[$field] = match (true) {
                $value instanceof BackedEnum => $value->value,
                $value instanceof CarbonInterface => $value->toDateString(),
                default => $value,
            };
        }

        return $values;
    }

    /**
     * Days from today until the certificate expires, negative once it has; null without an expiry date.
     */
    public function daysToExpiry(): ?int
    {
        return $this->cert_expires_on === null ? null : (int) today()->diffInDays($this->cert_expires_on, false);
    }

    /**
     * The name people know the item by: its system, else its host and port.
     */
    public function label(): string
    {
        return $this->system_name ?? $this->hostPort();
    }

    /**
     * The label with the host and port after it when the label is the system name, so items sharing one are told apart.
     */
    public function distinctLabel(): string
    {
        return $this->system_name !== null && $this->host !== null ? "{$this->system_name} ({$this->hostPort()})" : $this->label();
    }

    /**
     * The host and port as `host:port`; blank without a host.
     */
    public function hostPort(): string
    {
        return $this->host === null ? '' : "{$this->host}:{$this->port}";
    }
}
