<?php

namespace App\Actions\Settings;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\MailSettings;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Sets the mail signature; a blank one goes back to the app's name. Saving what is already there writes nothing.
 */
class SaveMailSignature extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without settings.update
     * @throws ValidationException under `signature` when it is over 500 characters
     */
    public function handle(Actor $actor, string $signature): void
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'settings.update'));

        $signature = trim(str_replace("\r\n", "\n", $signature));
        Validator::make(['signature' => $signature], ['signature' => ['string', 'max:500']])->validate();
        $signature = $signature === '' ? null : $signature;

        $settings = MailSettings::current() ?? new MailSettings;
        $before = $settings->signature;
        if ($signature === $before) {
            return;
        }

        $this->transaction(function () use ($actor, $settings, $before, $signature): void {
            $settings->fill(['signature' => $signature])->save();

            $this->record($actor, $settings, 'mail_settings.updated', 'Changed the mail signature',
                ['signature' => $before], ['signature' => $signature]);
        });
    }
}
