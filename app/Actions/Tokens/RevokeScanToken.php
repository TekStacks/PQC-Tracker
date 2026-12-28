<?php

namespace App\Actions\Tokens;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\ScanToken;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Revokes a scan token, which refuses its very next request. Revoking a revoked token writes nothing.
 */
class RevokeScanToken extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @return bool whether it changed
     *
     * @throws AuthorizationException without scan_tokens.manage
     */
    public function handle(Actor $actor, ScanToken $token): bool
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'scan_tokens.manage'));

        if ($token->isRevoked()) {
            return false;
        }

        $this->transaction(function () use ($actor, $token): void {
            $token->forceFill(['revoked_at' => now()])->save();
            $token->tokens()->update(['revoked' => true]);

            $this->record($actor, $token, 'scan_token.revoked', "Revoked scan token {$token->name}", ['revoked' => false], ['revoked' => true]);
        });

        return true;
    }
}
