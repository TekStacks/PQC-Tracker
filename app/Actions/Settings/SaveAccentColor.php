<?php

namespace App\Actions\Settings;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\BrandingSettings;
use App\Support\Abilities\Permission;
use App\Support\Accent;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Sets the accent color the brand shades are worked out from; a blank one or the stock blue returns the stock colors.
 * Saving what is already there writes nothing.
 */
class SaveAccentColor extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @param  string  $color  # and six hex digits, or blank or the stock blue for the stock colors
     *
     * @throws AuthorizationException without settings.update
     * @throws ValidationException under `accent_color` when it is not # and six hex digits
     */
    public function handle(Actor $actor, string $color): void
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'settings.update'));

        $color = strtolower(trim($color));
        if ($color !== '' && preg_match(Accent::PATTERN, $color) !== 1) {
            throw ValidationException::withMessages(['accent_color' => 'Enter the color as # and six hex digits, such as '.Accent::STOCK.'.']);
        }
        $color = in_array($color, ['', Accent::STOCK], true) ? null : $color;

        $settings = BrandingSettings::current() ?? new BrandingSettings;
        $before = $settings->accent_color;
        if ($color === $before) {
            return;
        }

        $this->transaction(function () use ($actor, $settings, $before, $color): void {
            $settings->fill(['accent_color' => $color])->save();

            $this->record($actor, $settings, 'branding_settings.updated', $color === null ? 'Cleared the accent color' : 'Changed the accent color',
                ['accent_color' => $before], ['accent_color' => $color]);
        });
    }
}
