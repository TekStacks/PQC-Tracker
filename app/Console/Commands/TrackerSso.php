<?php

namespace App\Console\Commands;

use App\Actions\Settings\SaveOidcSettings;
use App\Actions\Settings\SetOidcOnlyWayIn;
use App\Auth\Oidc\OidcDiscovery;
use App\Exceptions\ActionRefused;
use App\Models\OidcSettings;
use App\Support\Actor\Actor;
use App\Support\Actor\Channel;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

/**
 * Sets the Microsoft sign-in issuer, client id and secret from the server, or turns "only way in" off. Saves even
 * when discovery fails, so it is always a way back from bad settings.
 */
class TrackerSso extends Command
{
    protected $signature = 'tracker:sso {--allow-local : Turn off Only allow sign in with Microsoft}';

    protected $description = 'Set the Microsoft sign-in provider, or turn password sign-in back on';

    public function handle(SaveOidcSettings $save, SetOidcOnlyWayIn $onlyWayIn, OidcDiscovery $discovery): int
    {
        $actor = Actor::system(Channel::Console, 'tracker:sso');
        $settings = OidcSettings::current();

        if ($this->option('allow-local')) {
            return $this->allowLocal($onlyWayIn, $actor, $settings);
        }

        $issuer = trim((string) $this->ask('Issuer URL', $settings?->issuer_url));
        $clientId = trim((string) $this->ask('Client id', $settings?->client_id));
        $secret = $this->secret('Client secret (blank keeps the saved one)');

        $result = $discovery->check($issuer);
        if ($result->found) {
            $this->info($result->message);
        } else {
            $this->warn($result->message);
            $this->warn('Saving anyway: Microsoft sign-in will not work until the issuer answers.');
        }

        try {
            $changed = $save->handle($actor, [
                ...$settings?->display_name !== null ? ['display_name' => $settings->display_name] : [],
                'issuer_url' => $issuer,
                'client_id' => $clientId,
                'client_secret' => $secret,
            ]);
        } catch (ValidationException $e) {
            foreach ($e->validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        } catch (ActionRefused $e) {
            $this->error($e->getMessage().' Run php artisan tracker:sso --allow-local to turn it off.');

            return self::FAILURE;
        }

        $this->info($changed === [] ? 'Nothing changed.' : 'Saved the Microsoft sign-in settings.');

        return self::SUCCESS;
    }

    private function allowLocal(SetOidcOnlyWayIn $onlyWayIn, Actor $actor, ?OidcSettings $settings): int
    {
        if ($settings === null) {
            $this->info('Microsoft sign-in is not set up, so password sign-in is already on. Nothing changed.');

            return self::SUCCESS;
        }

        if (! $onlyWayIn->handle($actor, false)) {
            $this->info('Password sign-in is already on. Nothing changed.');

            return self::SUCCESS;
        }

        $this->info("Turned off Only allow sign in with {$settings->label()}. Password sign-in works again.");

        return self::SUCCESS;
    }
}
