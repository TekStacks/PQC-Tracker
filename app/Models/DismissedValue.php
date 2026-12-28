<?php

namespace App\Models;

use App\Support\Findings\ScanValues;
use Illuminate\Database\Eloquent\Model;

/**
 * A scanned value a reviewer dismissed or left unticked for a host and port. A scan reporting the same value again
 * is not queued for it.
 */
class DismissedValue extends Model
{
    /** The fields whose dismissed values keep a scanned row quiet. */
    public const array FIELDS = [...ScanValues::COMPARED, 'scan_error'];

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['port' => 'integer', 'value' => 'json'];
    }

    /**
     * Remembers the finding's values for the given fields, replacing what was remembered for them. Fields outside
     * FIELDS, or that the finding does not carry, are skipped.
     *
     * @param  list<string>  $fields
     */
    public static function remember(Finding $finding, array $fields): void
    {
        $rows = [];

        foreach (array_intersect($fields, self::FIELDS) as $field) {
            if (array_key_exists($field, $finding->values)) {
                $rows[] = [
                    'host' => $finding->host,
                    'port' => $finding->port,
                    'field' => $field,
                    'value' => json_encode($finding->values[$field]),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        if ($rows !== []) {
            self::query()->upsert($rows, ['host', 'port', 'field'], ['value', 'updated_at']);
        }
    }
}
