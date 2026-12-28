<?php

namespace App\Queries\Inventory;

use App\Enums\Priority;
use App\Enums\RemediationStatus;
use App\Models\Item;
use App\Support\ItemValues;
use Illuminate\Database\Eloquent\Builder;

/**
 * What the published list and item queries share: published items that are not retired, read with the visible fields
 * only, so a hidden value is never loaded, searched or sorted on.
 */
final class PublishedItems
{
    /** The fields held as free text, which a search reaches when they are visible. */
    private const array TEXT = [
        'system_name', 'host', 'owner', 'protects', 'tls_version', 'cipher_suite', 'kex_group', 'cert_key_type',
        'cert_sig_alg', 'cert_issuer', 'cert_subject', 'cert_sans', 'chain_trusted', 'who_can_change', 'notes',
        'scan_tool', 'scan_error', 'remediation_notes',
    ];

    /**
     * Published items that are not retired, selecting the id and the visible fields; the vendor as its name.
     *
     * @param  list<string>  $visible
     * @return Builder<Item>
     */
    public static function query(array $visible): Builder
    {
        $query = Item::query()->select('items.id')->where('published', true)->whereNull('retired_at');

        foreach ($visible as $field) {
            $field === 'vendor_id'
                ? $query->selectRaw('(select name from vendors where vendors.id = items.vendor_id) as vendor_name')
                : $query->addSelect($field);
        }

        return $query;
    }

    /**
     * Narrows to items where the term is part of a visible text field or, when the vendor is visible, its name.
     *
     * @param  Builder<Item>  $query
     * @param  list<string>  $visible
     */
    public static function search(Builder $query, array $visible, string $search): void
    {
        $term = '%'.addcslashes($search, '\\%_').'%';
        $columns = array_values(array_intersect($visible, self::TEXT));

        if (in_array('vendor_id', $visible, true)) {
            $columns[] = '(select name from vendors where vendors.id = items.vendor_id)';
        }

        $query->where(function (Builder $query) use ($columns, $term): void {
            $query->whereRaw('0 = 1');

            foreach ($columns as $column) {
                $query->orWhereRaw("{$column} like ? escape '\\'", [$term]);
            }
        });
    }

    /**
     * Orders by a visible field, with items that have no value last, then by system name when visible, then by id. A
     * field that is not visible leaves the default order.
     *
     * @param  Builder<Item>  $query
     * @param  list<string>  $visible
     */
    public static function sort(Builder $query, array $visible, ?string $sort, bool $descending): void
    {
        if ($sort !== null && in_array($sort, $visible, true)) {
            // Each expression is written here, never taken from the input, so no input reaches the raw SQL.
            $column = self::sortExpression($sort);
            $query->orderByRaw("{$column} is null")->orderByRaw("{$column} ".($descending ? 'desc' : 'asc'));
        }

        if (in_array('system_name', $visible, true)) {
            $query->orderByRaw('system_name is null')->orderByRaw('lower(system_name)');
        }

        $query->orderBy('items.id');
    }

    /**
     * The item as the view shows it, from a row read by query().
     *
     * @param  list<string>  $visible
     */
    public static function present(Item $item, array $visible): PublishedItem
    {
        $raw = $item->getAttributes();
        $values = [];

        foreach ($visible as $field) {
            $values[$field] = match ($field) {
                'vendor_id' => (string) ($raw['vendor_name'] ?? ''),
                'pq_hybrid' => self::hybrid($raw['pq_hybrid']),
                default => ItemValues::format($field, $raw[$field]),
            };
        }

        $label = ($values['system_name'] ?? '') !== '' ? $values['system_name'] : "Item {$item->id}";

        return new PublishedItem((int) $item->id, $label, $values);
    }

    /** PQ hybrid as Yes, No or Not tested; blank when nothing is recorded. */
    private static function hybrid(?string $value): string
    {
        return match (true) {
            $value === null => '',
            str_starts_with($value, 'Not tested') => 'Not tested',
            str_starts_with($value, 'Yes') => 'Yes',
            default => 'No',
        };
    }

    private static function sortExpression(string $field): string
    {
        return match (true) {
            $field === 'vendor_id' => '(select lower(name) from vendors where vendors.id = items.vendor_id)',
            $field === 'priority' => self::rank('priority', Priority::cases()),
            $field === 'remediation_status' => self::rank('remediation_status', RemediationStatus::cases()),
            $field === 'pq_hybrid' => "(case when pq_hybrid is null or substr(pq_hybrid, 1, 10) = 'Not tested' then null when substr(pq_hybrid, 1, 3) = 'Yes' then 1 else 0 end)",
            in_array($field, self::TEXT, true) => "lower({$field})",
            default => $field,
        };
    }

    /**
     * An expression giving each enum value its position among the cases.
     *
     * @param  array<int, Priority|RemediationStatus>  $cases
     */
    private static function rank(string $column, array $cases): string
    {
        $whens = collect($cases)->map(fn (Priority|RemediationStatus $case, int $rank): string => "when '{$case->value}' then {$rank}")->implode(' ');

        return "(case {$column} {$whens} end)";
    }
}
