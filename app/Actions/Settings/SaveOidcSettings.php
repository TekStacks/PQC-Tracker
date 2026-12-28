<?php

namespace App\Actions\Settings;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Enums\Role;
use App\Exceptions\ActionRefused;
use App\Models\OidcSettings;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\Audit\SecretChanged;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Saves the OIDC settings. Changing the connection (issuer, client id or secret) clears the last Test, and is refused
 * while the provider is the only way in. Saving the same values writes nothing.
 */
class SaveOidcSettings extends Action implements BrowserOnly
{
    private const DOMAIN = '/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z](?:[a-z0-9-]{0,61}[a-z0-9])?$/';

    private const CONNECTION = ['issuer_url', 'client_id', 'client_secret'];

    public function __construct(private Permission $permission) {}

    /**
     * @param  array<string, mixed>  $data  display_name (blank names the provider Microsoft), issuer_url, client_id and
     *                                      client_secret (blank keeps the saved one); allowed_domains and default_role
     *                                      are left as saved when the key is missing
     * @return list<string> the settings that changed
     *
     * @throws AuthorizationException without settings.update
     * @throws ValidationException
     * @throws ActionRefused when the connection changes while the provider is the only way in
     */
    public function handle(Actor $actor, array $data): array
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'settings.update'));

        $settings = OidcSettings::current() ?? new OidcSettings;
        $domains = array_key_exists('allowed_domains', $data) ? self::domains($data['allowed_domains']) : ($settings->allowed_domains ?? []);
        $keepsRole = ! array_key_exists('default_role', $data) && $settings->default_role !== null;
        $valid = Validator::make([...$data, 'allowed_domains' => $domains], [
            'display_name' => ['nullable', 'string', 'max:60', 'not_regex:/[\r\n]/'],
            'issuer_url' => ['required', 'string', 'max:255', 'url:https'],
            'client_id' => ['required', 'string', 'max:255', 'not_regex:/[\r\n]/'],
            'client_secret' => [$settings->exists ? 'nullable' : 'required', 'string', 'max:1000'],
            'allowed_domains' => ['array', 'max:50', function (string $attribute, array $value, Closure $fail): void {
                foreach ($value as $domain) {
                    if (strlen($domain) > 253 || ! preg_match(self::DOMAIN, $domain)) {
                        $fail("\"{$domain}\" is not a domain name. Enter only the part after the @, such as example.com.");
                    }
                }
            }],
            'default_role' => [Rule::requiredIf($domains !== [] && ! $keepsRole), 'nullable', 'string',
                Rule::in([Role::Editor->value, Role::Viewer->value, Role::PublishedViewer->value])],
        ], [
            'issuer_url.url' => 'The issuer must be an https address.',
            'client_secret.required' => 'Enter the client secret from your provider.',
            'default_role.required' => 'Choose the role new people get.',
            'default_role.in' => 'Choose Editor, Viewer or Published viewer.',
        ])->validate();

        $label = $settings->label();
        $name = trim((string) ($valid['display_name'] ?? ''));
        $settings->fill([
            ...$name !== '' || $settings->display_name !== null ? ['display_name' => $name !== '' ? $name : null] : [],
            'issuer_url' => trim($valid['issuer_url']),
            'client_id' => trim($valid['client_id']),
            ...array_key_exists('allowed_domains', $data) ? ['allowed_domains' => $domains ?: null] : [],
            ...array_key_exists('default_role', $data) ? ['default_role' => $valid['default_role'] ?? null] : [],
        ]);
        $secret = $valid['client_secret'] ?? null;
        if (filled($secret) && ! $settings->hasSecret($secret)) {
            $settings->replaceSecret($secret);
        }

        if ($settings->exists && array_intersect(self::CONNECTION, array_keys($settings->getDirty())) !== []) {
            if ($settings->only_way_in) {
                throw new ActionRefused("Turn off Only allow sign in with {$label} before changing the provider.");
            }
            $settings->tested_at = null;
        }

        $changed = array_keys($settings->getDirty());
        if ($changed === []) {
            return [];
        }

        return $this->transaction(function () use ($actor, $settings, $changed): array {
            // Read before saving, and never the secret, which a changed app key could not decrypt.
            $old = [];
            if ($settings->exists) {
                foreach (array_diff($changed, ['client_secret']) as $key) {
                    $old[$key] = $settings->getOriginal($key);
                }
            }

            $settings->save();

            $new = [];
            foreach ($changed as $key) {
                $new[$key] = $key === 'client_secret' ? new SecretChanged : $settings->getAttribute($key);
            }

            $this->record($actor, $settings, 'oidc_settings.updated', 'Changed the Microsoft sign-in settings: '.implode(', ', $changed),
                self::readable($old), self::readable($new));

            return $changed;
        });
    }

    /**
     * @return list<string>
     */
    private static function domains(mixed $domains): array
    {
        return array_values(array_unique(array_filter(array_map(
            fn ($domain) => Str::lower(ltrim(trim((string) $domain), '@')),
            is_array($domains) ? $domains : [],
        ), fn (string $domain) => $domain !== '')));
    }

    /**
     * The role by its label and the domains as one line.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private static function readable(array $values): array
    {
        if (array_key_exists('allowed_domains', $values)) {
            $values['allowed_domains'] = implode(', ', $values['allowed_domains'] ?? []);
        }
        if (array_key_exists('default_role', $values)) {
            $values['default_role'] = $values['default_role']?->label();
        }

        return $values;
    }
}
