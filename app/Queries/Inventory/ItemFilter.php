<?php

namespace App\Queries\Inventory;

use App\Enums\Priority;
use App\Enums\RemediationStatus;

/**
 * What the items list is narrowed to. Built from untrusted input: a value it does not recognize is dropped, so it
 * filters nothing.
 */
final readonly class ItemFilter
{
    /** The expiry windows: already expired, or expiring within that many days. */
    public const array EXPIRY_WINDOWS = ['expired', '30', '60', '90'];

    /** Retired items alongside the rest, or retired items only. */
    public const array RETIRED = ['with', 'only'];

    /** The columns the list sorts by. */
    public const array SORTS = ['system', 'host', 'vendor', 'priority', 'status', 'pq_hybrid', 'key_type', 'expiry', 'target_date'];

    public function __construct(
        public ?int $vendor = null,
        public ?Priority $priority = null,
        public ?RemediationStatus $status = null,
        public ?string $keyType = null,
        public ?bool $pqHybrid = null,
        public ?string $expiry = null,
        public ?string $retired = null,
        public bool $overdue = false,
        public ?string $search = null,
        public ?string $sort = null,
        public bool $descending = false,
    ) {}

    /**
     * Reads the filter from request input such as the page's URL.
     *
     * @param  array<string, mixed>  $input  keys vendor, priority, status, key_type, pq (yes or no), expiry, retired,
     *                                       overdue (yes), search (part of the system, host, cert subject or SANs), sort and
     *                                       direction (asc or desc)
     */
    public static function fromArray(array $input): self
    {
        $text = fn (string $key): ?string => is_scalar($input[$key] ?? null) && trim((string) $input[$key]) !== ''
            ? trim((string) $input[$key])
            : null;
        $vendor = $text('vendor');

        return new self(
            vendor: $vendor !== null && ctype_digit($vendor) ? (int) $vendor : null,
            priority: Priority::tryFrom($text('priority') ?? ''),
            status: RemediationStatus::tryFrom($text('status') ?? ''),
            keyType: $text('key_type'),
            pqHybrid: match ($text('pq')) {
                'yes' => true,
                'no' => false,
                default => null,
            },
            expiry: in_array($text('expiry'), self::EXPIRY_WINDOWS, true) ? $text('expiry') : null,
            retired: in_array($text('retired'), self::RETIRED, true) ? $text('retired') : null,
            overdue: $text('overdue') === 'yes',
            search: $text('search'),
            sort: in_array($text('sort'), self::SORTS, true) ? $text('sort') : null,
            descending: $text('direction') === 'desc',
        );
    }

    /**
     * The filter as the input fromArray() reads, with only the keys that narrow or sort the list.
     *
     * @return array<string, string>
     */
    public function toArray(): array
    {
        return array_filter([
            'vendor' => $this->vendor === null ? null : (string) $this->vendor,
            'priority' => $this->priority?->value,
            'status' => $this->status?->value,
            'key_type' => $this->keyType,
            'pq' => $this->pqHybrid === null ? null : ($this->pqHybrid ? 'yes' : 'no'),
            'expiry' => $this->expiry,
            'retired' => $this->retired,
            'overdue' => $this->overdue ? 'yes' : null,
            'search' => $this->search,
            'sort' => $this->sort,
            'direction' => $this->descending ? 'desc' : null,
        ], fn (?string $value): bool => $value !== null);
    }
}
