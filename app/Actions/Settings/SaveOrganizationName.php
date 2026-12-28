<?php

namespace App\Actions\Settings;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\BrandingSettings;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Sets the organization's name; a blank one clears it. Saving what is already there writes nothing.
 */
class SaveOrganizationName extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without settings.update
     * @throws ValidationException under `organization_name` when it is over 100 characters
     */
    public function handle(Actor $actor, string $name): void
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'settings.update'));

        $name = trim((string) preg_replace('/\s+/u', ' ', $name));
        Validator::make(['organization_name' => $name], ['organization_name' => ['string', 'max:100']])->validate();
        $name = $name === '' ? null : $name;

        $settings = BrandingSettings::current() ?? new BrandingSettings;
        $before = $settings->organization_name;
        if ($name === $before) {
            return;
        }

        $this->transaction(function () use ($actor, $settings, $before, $name): void {
            $settings->fill(['organization_name' => $name])->save();

            $this->record($actor, $settings, 'branding_settings.updated', 'Changed the organization name',
                ['organization_name' => $before], ['organization_name' => $name]);
        });
    }
}
