<?php

namespace App\Actions\Settings;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\BrandingSettings;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\Logo;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * Removes the logo from one slot, which then shows its fallback or the stock mark. An empty slot writes nothing.
 */
class RemoveLogo extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without settings.update
     * @throws InvalidArgumentException for a slot that does not exist
     */
    public function handle(Actor $actor, string $slot): void
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'settings.update'));
        Logo::check($slot);

        $settings = BrandingSettings::current();
        $logos = $settings?->logos ?? [];
        $before = $logos[$slot] ?? null;
        if ($settings === null || $before === null) {
            return;
        }

        $this->transaction(function () use ($actor, $settings, $logos, $slot, $before): void {
            unset($logos[$slot]);
            $settings->fill(['logos' => $logos === [] ? null : $logos])->save();

            $this->record($actor, $settings, 'branding_settings.updated', 'Removed the '.Logo::SLOTS[$slot].' logo',
                ["logos.{$slot}" => $before], ["logos.{$slot}" => null]);
        });

        Storage::disk('local')->delete($before);
    }
}
