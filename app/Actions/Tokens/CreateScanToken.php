<?php

namespace App\Actions\Tokens;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\ScanToken;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\ScanTokenRules;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\ValidationException;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use RuntimeException;

/**
 * Makes a named scan token that may only post findings, and returns its secret once.
 */
class CreateScanToken extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission, private ClientRepository $clients) {}

    /**
     * @param  array<string, mixed>  $data  name, and expires_on (Y-m-d) when it should stop sooner or later than
     *                                      twelve months from now
     *
     * @throws AuthorizationException without scan_tokens.manage
     * @throws ValidationException
     */
    public function handle(Actor $actor, array $data): IssuedScanToken
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'scan_tokens.manage'));

        $valid = ScanTokenRules::validate($data);

        $expiresAt = $valid['expires_on'] === null ? now()->addYear() : Date::parse($valid['expires_on'])->endOfDay();

        return $this->transaction(function () use ($actor, $valid, $expiresAt): IssuedScanToken {
            $token = new ScanToken(['name' => $valid['name'], 'expires_at' => $expiresAt]);
            $token->forceFill(['created_by' => $actor->person?->getKey()])->save();

            $this->ensurePersonalAccessClient();
            $secret = $this->accessToken($token, $expiresAt);

            $this->record($actor, $token, 'scan_token.created', "Created scan token {$token->name}", [],
                ['name' => $token->name, 'expires_at' => $token->expires_at->toDateTimeString()]);

            return new IssuedScanToken($token, $secret);
        });
    }

    /**
     * Issues the Passport access token, signed to expire with the scan token.
     */
    private function accessToken(ScanToken $token, CarbonInterface $expiresAt): string
    {
        $default = Passport::personalAccessTokensExpireIn();
        Passport::personalAccessTokensExpireIn($expiresAt);

        try {
            return $token->createToken($token->name, [ScanToken::SCOPE])->accessToken;
        } finally {
            Passport::personalAccessTokensExpireIn($default);
        }
    }

    /**
     * The Passport client that issues scan tokens, made the first time one is needed.
     */
    private function ensurePersonalAccessClient(): void
    {
        $provider = (new ScanToken)->getProviderName();

        try {
            $this->clients->personalAccessClient($provider);
        } catch (RuntimeException) {
            $this->clients->createPersonalAccessGrantClient('Scan tokens', $provider);
        }
    }
}
