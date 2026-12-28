<?php

namespace App\Queries\Settings;

use App\Models\OidcSettings;

/**
 * What the Settings page shows about Microsoft sign-in. The saved secret itself is never included.
 */
final readonly class OidcSettingsView
{
    /**
     * @param  OidcSettings|null  $settings  the saved provider, null before one is saved
     * @param  bool  $secretSaved  whether a client secret is saved
     * @param  bool  $linkedAdmin  whether an active Admin is linked under the saved issuer
     * @param  bool  $signedInAfterTest  whether the Actor signed in with the provider after its last passing Test
     * @param  array{at: int, outcome: string, reason: string|null, verdict: string|null, claims: array<string, mixed>|null}|null  $attempt  the last sign-in debug recorded
     */
    public function __construct(
        public ?OidcSettings $settings,
        public bool $secretSaved,
        public bool $linkedAdmin,
        public bool $signedInAfterTest,
        public ?array $attempt,
    ) {}
}
