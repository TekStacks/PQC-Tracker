<?php

namespace App\Actions\Auth;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\OidcSettings;
use App\Support\Actor\Actor;

/**
 * Turns debug off for the sign-in it records, when debug is on. Of two sign-ins at once, only one turns it off.
 */
class RecordOidcDebug extends Action implements BrowserOnly
{
    /**
     * @param  Actor  $actor  who the sign-in ran as
     * @return bool whether debug was on, so this sign-in is the one kept
     */
    public function handle(Actor $actor): bool
    {
        $this->guard($actor, fn (): bool => true);

        $settings = OidcSettings::current();
        if ($settings === null || ! $settings->debug) {
            return false;
        }

        return $this->transaction(function () use ($actor, $settings): bool {
            // A conditional update, so a second sign-in racing this one finds debug already off.
            if (OidcSettings::query()->whereKey($settings->getKey())->where('debug', true)->update(['debug' => false]) !== 1) {
                return false;
            }

            $this->record($actor, $settings, 'oidc_settings.debug_recorded', "Recorded a {$settings->label()} sign-in for debug and turned debug off",
                ['debug' => true], ['debug' => false]);

            return true;
        });
    }
}
