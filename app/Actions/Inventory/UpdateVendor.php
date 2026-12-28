<?php

namespace App\Actions\Inventory;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Exceptions\ActionRefused;
use App\Models\Vendor;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\VendorRules;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Saves a vendor's fields against the version the person opened. Saving clears the "Check this vendor" flag, since
 * someone has now looked at it; saving the same values on an unflagged vendor writes nothing.
 */
class UpdateVendor extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @param  array<string, mixed>  $data  the fields in Vendor::FIELDS; anything else is ignored
     * @param  int  $version  the vendor's version when the person opened it
     * @return bool whether it changed
     *
     * @throws AuthorizationException without vendors.edit
     * @throws ValidationException
     * @throws ActionRefused when the vendor changed since that version
     */
    public function handle(Actor $actor, Vendor $vendor, array $data, int $version): bool
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'vendors.edit'));

        $valid = VendorRules::validate($data);

        return $this->transaction(function () use ($actor, $vendor, $valid, $version): bool {
            $vendor->refresh();

            if ($vendor->version !== $version) {
                throw new ActionRefused('Someone changed this vendor since you opened it.');
            }

            $before = $vendor->auditValues();
            $vendor->forceFill([...$valid, 'needs_check' => false]);
            $after = $vendor->auditValues();
            $changed = array_keys(array_filter($after, fn (mixed $value, string $field): bool => $value !== $before[$field], ARRAY_FILTER_USE_BOTH));

            if ($changed === []) {
                return false;
            }

            // Claims the version in one statement, so of two saves from the same version only one lands.
            $claimed = Vendor::query()->whereKey($vendor->getKey())->where('version', $version)->update(['version' => $version + 1]);

            if ($claimed === 0) {
                throw new ActionRefused('Someone changed this vendor since you opened it.');
            }

            $vendor->forceFill(['version' => $version + 1])->save();

            $only = array_flip($changed);
            $this->record($actor, $vendor, 'vendor.updated', "Updated vendor {$vendor->name}: ".implode(', ', $changed),
                array_intersect_key($before, $only), array_intersect_key($after, $only));

            return true;
        });
    }
}
