<?php

namespace App\Actions\Inventory;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Exceptions\ActionRefused;
use App\Models\Vendor;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;

/**
 * Retires a vendor with no active items, so it leaves the vendors list and the vendor picker. Its record is kept.
 */
class RetireVendor extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without vendors.edit
     * @throws ActionRefused when the vendor is already retired or still has active items
     */
    public function handle(Actor $actor, Vendor $vendor): void
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'vendors.edit'));

        $this->transaction(function () use ($actor, $vendor): void {
            $vendor->refresh();

            if ($vendor->retired_at !== null) {
                throw new ActionRefused("{$vendor->name} is already retired.");
            }

            $active = $vendor->items()->whereNull('retired_at')->count();

            if ($active > 0) {
                throw new ActionRefused("{$vendor->name} still has {$active} active ".Str::plural('item', $active).'. Move or retire them, or merge the vendor, first.');
            }

            $vendor->forceFill(['retired_at' => now(), 'version' => $vendor->version + 1])->save();

            $this->record($actor, $vendor, 'vendor.retired', "Retired vendor {$vendor->name}");
        });
    }
}
