<?php

namespace App\Queries\Settings;

use App\Auth\Oidc\OidcDebug;
use App\Models\OidcSettings;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\OidcReadiness;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * The Microsoft sign-in settings as the Settings page shows them: the saved provider, whether a secret is saved, the
 * only way in readiness for the Actor, and the last sign-in debug recorded.
 */
class ShowOidcSettings
{
    use ChecksPermission;

    public function __construct(private Permission $permission, private OidcDebug $debug) {}

    /**
     * @throws AuthorizationException without settings.view
     */
    public function handle(Actor $actor): OidcSettingsView
    {
        $this->ensurePermitted($this->permission->allows($actor, 'settings.view'));

        $settings = OidcSettings::current();

        return new OidcSettingsView(
            settings: $settings,
            secretSaved: filled($settings?->getAttributes()['client_secret'] ?? null),
            linkedAdmin: $settings !== null && OidcReadiness::linkedAdminExists($settings),
            signedInAfterTest: $settings !== null && OidcReadiness::signedInAfterTest($actor, $settings),
            attempt: $settings !== null ? $this->debug->latest() : null,
        );
    }
}
