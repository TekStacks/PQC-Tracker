<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * The one row of OIDC sign-in settings: the provider, who may sign up on their own, and how people get in.
 */
class OidcSettings extends Model
{
    protected $table = 'oidc_settings';

    protected $fillable = ['display_name', 'issuer_url', 'client_id', 'allowed_domains', 'default_role'];

    protected $hidden = ['client_secret'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'client_secret' => 'encrypted',
            'allowed_domains' => 'array',
            'default_role' => Role::class,
            'tested_at' => 'datetime',
            'only_way_in' => 'boolean',
            'debug' => 'boolean',
        ];
    }

    public static function current(): ?self
    {
        return self::query()->first();
    }

    /**
     * Whether Microsoft sign-in has an issuer, a client id and a secret saved.
     */
    public static function signInConfigured(): bool
    {
        $settings = self::current();

        return $settings !== null && filled($settings->issuer_url) && filled($settings->client_id)
            && filled($settings->getAttributes()['client_secret'] ?? null);
    }

    /**
     * The provider's name as people see it: the display name, else Microsoft.
     */
    public function label(): string
    {
        return $this->display_name ?? 'Microsoft';
    }

    /**
     * Whether the email's domain, exactly as written after the @, is one of the allowed domains.
     */
    public function allowsEmail(string $email): bool
    {
        return str_contains($email, '@') && in_array(Str::lower(Str::afterLast($email, '@')), $this->allowed_domains ?? [], true);
    }

    /**
     * Whether a typed secret is the one saved. A secret saved under another app key counts as different.
     */
    public function hasSecret(string $secret): bool
    {
        return $this->exists && rescue(fn (): bool => $this->client_secret === $secret, false, report: false);
    }

    /**
     * Sets a new secret, dirty without comparing it to the saved one, so the saved one is never decrypted.
     */
    public function replaceSecret(string $secret): void
    {
        unset($this->original['client_secret']);
        $this->client_secret = $secret;
    }
}
