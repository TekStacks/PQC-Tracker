<?php

namespace App\Support;

use App\Models\Item;
use App\Models\PublishedViewSettings;

/**
 * The item fields the published view may show, and the ones it shows now. Every other value stays off the view.
 */
final class PublishedFields
{
    /**
     * The fields shown until an Admin chooses others, in the order the view lists them.
     *
     * @var list<string>
     */
    public const array DEFAULT = ['system_name', 'vendor_id', 'protects', 'pq_hybrid', 'cert_expires_on', 'priority', 'remediation_status', 'target_date'];

    /**
     * Every field an Admin may make visible, in the order the view lists them, with its label. PQ hybrid shows only
     * yes, no or not tested.
     *
     * @return array<string, string>
     */
    public static function choices(): array
    {
        return array_replace(Item::FIELDS, ['pq_hybrid' => 'PQ hybrid key exchange (yes, no or not tested)']);
    }

    /**
     * The fields the published view shows now, in the order of the choices.
     *
     * @return list<string>
     */
    public static function visible(): array
    {
        $saved = PublishedViewSettings::current()?->visible_fields;

        return is_array($saved) ? self::normalize($saved) : self::DEFAULT;
    }

    /**
     * The known fields among those given, once each, in the order of the choices.
     *
     * @param  array<int, mixed>  $fields
     * @return list<string>
     */
    public static function normalize(array $fields): array
    {
        return array_values(array_filter(array_keys(self::choices()), fn (string $field): bool => in_array($field, $fields, true)));
    }
}
