<?php

namespace App\Actions\Inventory;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\Vendor;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\CsvWriter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;

/**
 * Exports every vendor, retired ones included, as CSV by name: its fields, its check flag and the day it was retired.
 * Each export is recorded.
 */
class ExportVendors extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @return string the CSV
     *
     * @throws AuthorizationException without inventory.export or vendors.view
     */
    public function handle(Actor $actor): string
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'inventory.export') && $this->permission->allows($actor, 'vendors.view'));

        $vendors = Vendor::query()->orderBy('name')->get();
        $count = $vendors->count();

        $this->transaction(fn () => $this->record($actor, null, 'vendors.exported', "Exported {$count} ".Str::plural('vendor', $count).' as CSV', [],
            ['kind' => 'vendors', 'filter' => [], 'rows' => $count]));

        return CsvWriter::write(
            [...array_values(Vendor::FIELDS), 'Check this vendor', 'Retired'],
            $vendors->map(fn (Vendor $vendor): array => [
                ...array_map(fn (string $field): mixed => $field === 'role' ? $vendor->role?->label() : $vendor->getAttribute($field), array_keys(Vendor::FIELDS)),
                $vendor->needs_check,
                $vendor->retired_at,
            ]),
        );
    }
}
