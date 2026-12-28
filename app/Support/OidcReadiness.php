<?php

namespace App\Support;

use App\Actions\Auth\SignInWithMicrosoft;
use App\Enums\Role;
use App\Models\AuditEntry;
use App\Models\OidcSettings;
use App\Models\User;
use App\Support\Actor\Actor;

/**
 * The checks that say whether Microsoft sign-in is ready to be the only way in.
 */
final class OidcReadiness
{
    /**
     * Whether an active Admin is linked to the provider under the saved issuer.
     */
    public static function linkedAdminExists(OidcSettings $settings): bool
    {
        return User::query()->where('role', Role::Admin)->where('active', true)->where('identity_provider', SignInWithMicrosoft::PROVIDER)
            ->whereNotNull('external_id')->where('identity_issuer', $settings->issuer_url)->exists();
    }

    /**
     * Whether the Actor is a person linked under the saved issuer whose Microsoft sign-in is in the audit log at or
     * after the last passing Test. False until a Test has passed.
     */
    public static function signedInAfterTest(Actor $actor, OidcSettings $settings): bool
    {
        $person = $actor->person;
        if ($settings->tested_at === null || $person === null || $person->identity_provider !== SignInWithMicrosoft::PROVIDER
            || $person->external_id === null || $person->identity_issuer !== $settings->issuer_url) {
            return false;
        }

        return AuditEntry::query()->where('event', 'user.signed_in')->where('causer_id', $person->getKey())
            ->where('attributes->method', 'microsoft')->where('created_at', '>=', $settings->tested_at)->exists();
    }
}
