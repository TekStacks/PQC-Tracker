<?php

namespace App\Actions\Settings;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Auth\Oidc\DiscoveryResult;
use App\Auth\Oidc\OidcDiscovery;
use App\Models\OidcSettings;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Checks an issuer's discovery document. When it passes for the saved issuer, records when it passed.
 */
class TestOidcSettings extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission, private OidcDiscovery $discovery) {}

    /**
     * @throws AuthorizationException without settings.update
     */
    public function handle(Actor $actor, string $issuer): DiscoveryResult
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'settings.update'));

        $result = $this->discovery->check($issuer);
        $settings = OidcSettings::current();
        if (! $result->found || $settings === null || trim($issuer) !== $settings->issuer_url) {
            return $result;
        }

        $this->transaction(function () use ($actor, $settings): void {
            $settings->forceFill(['tested_at' => now()])->save();

            $this->record($actor, $settings, 'oidc_settings.tested', "Tested Microsoft sign-in at {$settings->issuer_url}", [], ['issuer_url' => $settings->issuer_url]);
        });

        return $result;
    }
}
