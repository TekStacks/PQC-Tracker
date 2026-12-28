<?php

namespace App\Auth\Oidc;

use App\Exceptions\SignInRefused;
use App\Models\OidcSettings;
use App\Models\User;
use Firebase\JWT\BeforeValidException;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Firebase\JWT\SignatureInvalidException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

/**
 * The OIDC authorization code flow with PKCE, state and nonce. It starts a sign-in or a link in this browser's
 * session, then on the way back checks the state, swaps the code for an ID token and checks the token.
 */
final class OidcFlow
{
    public const SESSION_KEY = 'oidc.flow';

    public const SIGN_IN = 'sign_in';

    public const LINK = 'link';

    public const FAILED = 'Sign-in did not complete. Try again.';

    private const TTL_SECONDS = 600;

    private const LEEWAY_SECONDS = 60;

    public function __construct(private readonly OidcDiscovery $discovery, private readonly Request $request, private readonly OidcDebug $debug) {}

    /**
     * Starts a flow in this session and returns the provider's address to send the browser to.
     *
     * @param  User|null  $linking  the signed in user a link is for; null for a sign-in
     *
     * @throws SignInRefused when sign-in is not configured or the provider cannot be read
     */
    public function begin(string $purpose, ?User $linking = null): string
    {
        $settings = $this->settings();
        $document = $this->document($settings);
        $flow = ['state' => Str::random(40), 'nonce' => Str::random(40), 'verifier' => Str::random(64),
            'purpose' => $purpose, 'user' => $linking?->getKey(), 'expires' => now()->getTimestamp() + self::TTL_SECONDS];
        $this->request->session()->put(self::SESSION_KEY, $flow);

        $endpoint = (string) $document['authorization_endpoint'];

        return $endpoint.(str_contains($endpoint, '?') ? '&' : '?').http_build_query([
            'response_type' => 'code',
            'client_id' => $settings->client_id,
            'redirect_uri' => self::redirectUri(),
            'scope' => 'openid email profile',
            'state' => $flow['state'],
            'nonce' => $flow['nonce'],
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $flow['verifier'], true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
        ]);
    }

    /**
     * Finishes the flow this session started, once: the started flow is forgotten whatever the outcome.
     *
     * @return array{purpose: string, user: int|null, claims: array<string, mixed>}
     *
     * @throws SignInRefused with the check that failed as its reason
     */
    public function finish(): array
    {
        $this->debug->begin();
        $flow = $this->request->session()->pull(self::SESSION_KEY);
        $state = $this->request->query('state');
        if (! is_array($flow) || ! is_string($state) || ! is_string($flow['state'] ?? null) || ! hash_equals($flow['state'], $state)) {
            throw self::refuse('state');
        }
        if ((int) ($flow['expires'] ?? 0) < now()->getTimestamp()) {
            throw self::refuse('state_expired');
        }
        $settings = $this->settings();
        if ($this->request->filled('error') || ! is_string($code = $this->request->query('code')) || $code === '') {
            throw self::refuse('provider_error');
        }

        $document = $this->document($settings);
        try {
            $response = $this->discovery->postForm((string) $document['token_endpoint'], [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => self::redirectUri(),
                'code_verifier' => (string) $flow['verifier'],
            ], (string) $settings->client_id, (string) $settings->client_secret);
        } catch (OidcUnavailable) {
            throw self::refuse('token_unreachable');
        }
        $idToken = $response->json('id_token');
        if (! $response->successful() || ! is_string($idToken)) {
            throw self::refuse('token_missing');
        }

        $claims = $this->verify($idToken, $settings, $document, (string) $flow['nonce']);
        $this->debug->checked($claims);

        return ['purpose' => (string) $flow['purpose'], 'user' => $flow['user'] ?? null, 'claims' => $claims];
    }

    /**
     * Checks the token's signature against the provider's published RSA keys, its expiry, issuer, audience, nonce
     * and subject.
     *
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     *
     * @throws SignInRefused
     */
    private function verify(string $idToken, OidcSettings $settings, array $document, string $nonce): array
    {
        try {
            $keys = $this->discovery->get((string) $document['jwks_uri'])->json();
        } catch (OidcUnavailable) {
            throw self::refuse('keys_unreachable');
        }
        try {
            JWT::$leeway = self::LEEWAY_SECONDS;
            $claims = (array) JWT::decode($idToken, JWK::parseKeySet(self::rsaKeys($keys), 'RS256'));
        } catch (SignatureInvalidException) {
            throw self::refuse('signature');
        } catch (ExpiredException) {
            throw self::refuse('expired');
        } catch (BeforeValidException) {
            throw self::refuse('not_yet_valid');
        } catch (Throwable) {
            throw self::refuse('token_invalid');
        }

        $audiences = is_array($claims['aud'] ?? null) ? $claims['aud'] : [$claims['aud'] ?? null];
        $checks = [
            'issuer' => ($claims['iss'] ?? null) === $settings->issuer_url,
            'audience' => in_array($settings->client_id, $audiences, true)
                && (count($audiences) === 1 || ($claims['azp'] ?? null) === $settings->client_id),
            'nonce' => is_string($claims['nonce'] ?? null) && hash_equals($nonce, $claims['nonce']),
            'subject' => is_string($claims['sub'] ?? null) && $claims['sub'] !== '' && strlen($claims['sub']) <= 255,
        ];
        foreach ($checks as $reason => $passed) {
            if (! $passed) {
                throw self::refuse($reason);
            }
        }

        return $claims;
    }

    /**
     * A shared secret, or a public key marked for a shared secret algorithm, would let anyone who reads the key set
     * sign tokens, so only RSA keys for RSA algorithms are kept.
     *
     * @return array{keys: list<array<string, mixed>>}
     */
    private static function rsaKeys(mixed $set): array
    {
        $keys = is_array($set) && is_array($set['keys'] ?? null) ? $set['keys'] : [];

        return ['keys' => array_values(array_filter($keys, fn ($key) => is_array($key)
            && ($key['kty'] ?? null) === 'RSA'
            && (! isset($key['alg']) || str_starts_with((string) $key['alg'], 'RS'))))];
    }

    /**
     * @throws SignInRefused
     */
    private function settings(): OidcSettings
    {
        return OidcSettings::signInConfigured() ? OidcSettings::current() : throw self::refuse('not_configured');
    }

    /**
     * @return array<string, mixed>
     *
     * @throws SignInRefused
     */
    private function document(OidcSettings $settings): array
    {
        try {
            return $this->discovery->document($settings->issuer_url);
        } catch (OidcUnavailable) {
            throw self::refuse('discovery');
        }
    }

    private static function refuse(string $reason): SignInRefused
    {
        return new SignInRefused($reason, self::FAILED);
    }

    public static function redirectUri(): string
    {
        return route('login.oidc.callback');
    }
}
