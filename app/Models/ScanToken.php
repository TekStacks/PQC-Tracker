<?php

namespace App\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

/**
 * A named token a scan machine posts findings with. It belongs to the tracker, not to the Admin who made it, so it
 * keeps working when its maker is deactivated. A request carrying it authenticates as this record on the API guard.
 */
class ScanToken extends Model implements AuthenticatableContract, OAuthenticatable
{
    use Authenticatable, HasApiTokens;

    /** The one scope a scan token carries. */
    public const string SCOPE = 'findings:create';

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'last_used_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function maker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The auth provider that resolves a bearer token to its scan token.
     */
    public function getProviderName(): string
    {
        return 'scan_tokens';
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
