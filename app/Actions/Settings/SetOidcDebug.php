<?php

namespace App\Actions\Settings;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Auth\Oidc\OidcDebug;
use App\Exceptions\ActionRefused;
use App\Models\OidcSettings;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Turns debug on or off. While it is on, the next Microsoft sign-in is recorded for the Settings page; turning it on
 * forgets the last one. Setting it as it already is writes nothing.
 */
class SetOidcDebug extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission, private OidcDebug $debug) {}

    /**
     * @return bool whether it changed
     *
     * @throws AuthorizationException without settings.update
     * @throws ActionRefused when turning it on before a provider is saved
     */
    public function handle(Actor $actor, bool $on): bool
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'settings.update'));

        $settings = OidcSettings::current();
        if ($settings === null) {
            return $on ? throw new ActionRefused('Set up the provider first.') : false;
        }
        if ($settings->debug === $on) {
            return false;
        }

        $this->transaction(function () use ($actor, $settings, $on): void {
            $settings->forceFill(['debug' => $on])->save();

            $this->record($actor, $settings, $on ? 'oidc_settings.debug_on' : 'oidc_settings.debug_off',
                ($on ? 'Turned on' : 'Turned off')." debug for {$settings->label()} sign-in",
                ['debug' => ! $on], ['debug' => $on]);
        });

        if ($on) {
            $this->debug->forget();
        }

        return true;
    }
}
