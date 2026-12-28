<?php

namespace App\Actions\Inventory;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\Vendor;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\VendorRules;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Creates a vendor by hand. A vendor made this way is not flagged for checking.
 */
class CreateVendor extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @param  array<string, mixed>  $data  the fields in Vendor::FIELDS; anything else is ignored
     *
     * @throws AuthorizationException without vendors.edit
     * @throws ValidationException
     */
    public function handle(Actor $actor, array $data): Vendor
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'vendors.edit'));

        $valid = VendorRules::validate($data);

        return $this->transaction(function () use ($actor, $valid): Vendor {
            $vendor = new Vendor;
            $vendor->forceFill($valid)->save();

            $values = array_intersect_key($vendor->auditValues(), Vendor::FIELDS);
            $this->record($actor, $vendor, 'vendor.created', "Created vendor {$vendor->name}", [],
                array_filter($values, fn (mixed $value): bool => $value !== null));

            return $vendor;
        });
    }
}
