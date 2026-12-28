<?php

namespace App\Actions\Inventory;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Exceptions\ActionRefused;
use App\Models\Vendor;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Restores a retired vendor to the vendors list and the vendor picker.
 */
class RestoreVendor extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without vendors.edit
     * @throws ActionRefused when the vendor is not retired
     */
    public function handle(Actor $actor, Vendor $vendor): void
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'vendors.edit'));

        $this->transaction(function () use ($actor, $vendor): void {
            $vendor->refresh();

            if ($vendor->retired_at === null) {
                throw new ActionRefused("{$vendor->name} is not retired.");
            }

            $vendor->forceFill(['retired_at' => null, 'version' => $vendor->version + 1])->save();

            $this->record($actor, $vendor, 'vendor.restored', "Restored vendor {$vendor->name}");
        });
    }
}
