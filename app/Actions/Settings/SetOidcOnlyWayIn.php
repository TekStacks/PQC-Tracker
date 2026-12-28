<?php

namespace App\Actions\Settings;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Exceptions\ActionRefused;
use App\Models\OidcSettings;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\OidcReadiness;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Turns "Only allow sign in with Microsoft" on or off. Turning it off always works; turning it on needs a saved
 * provider that passed a Test, an active Admin linked to it, and the acting Admin's own sign-in with it after the
 * Test. Setting it as it already is writes nothing.
 */
class SetOidcOnlyWayIn extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @return bool whether it changed
     *
     * @throws AuthorizationException without settings.update
     * @throws ActionRefused when it cannot be turned on yet
     */
    public function handle(Actor $actor, bool $on): bool
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'settings.update'));

        $settings = OidcSettings::current();
        if ($settings === null) {
            return $on ? throw new ActionRefused('Set up the provider first.') : false;
        }
        if ($settings->only_way_in === $on) {
            return false;
        }
        if ($on && $settings->tested_at === null) {
            throw new ActionRefused('Test the provider first.');
        }
        if ($on && ! OidcReadiness::linkedAdminExists($settings)) {
            throw new ActionRefused("No Admin is linked to {$settings->label()} yet, so no one could manage the tracker once it is the only way in. An Admin signs in with {$settings->label()} once to link it.");
        }
        if ($on && ! OidcReadiness::signedInAfterTest($actor, $settings)) {
            throw new ActionRefused("Sign in with {$settings->label()} yourself first, after the Test, so you know it lets you in.");
        }

        $this->transaction(function () use ($actor, $settings, $on): void {
            $settings->forceFill(['only_way_in' => $on])->save();

            $this->record($actor, $settings, $on ? 'oidc_settings.only_way_in_on' : 'oidc_settings.only_way_in_off',
                ($on ? 'Turned on' : 'Turned off')." Only allow sign in with {$settings->label()}",
                ['only_way_in' => ! $on], ['only_way_in' => $on]);
        });

        return true;
    }
}
