<?php

namespace App\Auth\Oidc;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use Throwable;

/**
 * Reads an issuer's OIDC discovery document over https, and makes the other requests to the provider. A document
 * that passed every check is cached per issuer; a failure is never cached.
 */
class OidcDiscovery
{
    public const MAX_BYTES = 100 * 1024;

    public const ENDPOINTS = ['authorization_endpoint', 'token_endpoint', 'jwks_uri'];

    private const CACHE_SECONDS = 3600;

    /**
     * Asks the provider now, whatever is cached, and refreshes the cache when the document passes.
     */
    public function check(string $issuer): DiscoveryResult
    {
        try {
            $document = $this->fetch($issuer);
        } catch (OidcUnavailable $e) {
            return new DiscoveryResult(false, $e->getMessage());
        }
        $issuer = trim($issuer);

        return new DiscoveryResult(true, "Found {$issuer}. Sign in at {$document['authorization_endpoint']}, tokens from {$document['token_endpoint']}, keys from {$document['jwks_uri']}.");
    }

    /**
     * The issuer's discovery document, from the cache when it holds one.
     *
     * @return array<string, mixed>
     *
     * @throws OidcUnavailable
     */
    public function document(string $issuer): array
    {
        return Cache::get(self::cacheKey($issuer)) ?? $this->fetch($issuer);
    }

    /**
     * @throws OidcUnavailable
     */
    public function get(string $url): Response
    {
        return $this->send($url, fn (PendingRequest $request) => $request->acceptJson()->get($url));
    }

    /**
     * Posts a form with the client's credentials as HTTP Basic auth, each part form encoded first.
     *
     * @param  array<string, string>  $form
     *
     * @throws OidcUnavailable
     */
    public function postForm(string $url, array $form, string $username, string $password): Response
    {
        return $this->send($url, fn (PendingRequest $request) => $request->acceptJson()->asForm()
            ->withBasicAuth(rawurlencode($username), rawurlencode($password))->post($url, $form));
    }

    /**
     * Reads and checks the document from the provider, and caches it once it passes.
     *
     * @return array<string, mixed>
     *
     * @throws OidcUnavailable
     */
    private function fetch(string $issuer): array
    {
        $issuer = trim($issuer);
        $parts = parse_url($issuer);
        if ($parts === false || ! isset($parts['scheme'], $parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            throw new OidcUnavailable('The issuer is not a web address.');
        }
        if (strtolower($parts['scheme']) !== 'https') {
            throw new OidcUnavailable('The issuer must be an https address.');
        }

        $response = $this->get(rtrim($issuer, '/').'/.well-known/openid-configuration');
        if ($response->redirect()) {
            throw self::notAnIssuer('its discovery address redirects to another address');
        }
        if (! $response->successful()) {
            throw self::notAnIssuer('its discovery address answered '.$response->status());
        }
        $document = json_decode($response->body(), true);
        if (! is_array($document)) {
            throw self::notAnIssuer('its discovery address answered with something that is not JSON');
        }
        if (! is_string($document['issuer'] ?? null) || $document['issuer'] === '') {
            throw self::notAnIssuer('its discovery document names no issuer');
        }
        if ($document['issuer'] !== $issuer) {
            $named = mb_substr(preg_replace('/[^\P{C}]/u', '', $document['issuer']) ?? '', 0, 255);

            throw new OidcUnavailable("The address entered is not an OIDC issuer as written: its discovery document names the issuer {$named}. Enter that as the issuer URL.");
        }

        $missing = array_values(array_filter(self::ENDPOINTS, fn (string $key) => ! self::isEndpoint($document[$key] ?? null)));
        if ($missing !== []) {
            throw new OidcUnavailable('The discovery document is missing '.implode(', ', $missing).'.');
        }

        Cache::put(self::cacheKey($issuer), $document, self::CACHE_SECONDS);

        return $document;
    }

    /**
     * Sends one request with no redirects, short timeouts and a size cap.
     *
     * @param  callable(PendingRequest): Response  $call
     *
     * @throws OidcUnavailable
     */
    private function send(string $url, callable $call): Response
    {
        $parts = parse_url($url);
        if ($parts === false || ! isset($parts['host']) || strtolower($parts['scheme'] ?? '') !== 'https') {
            throw new OidcUnavailable('The issuer must be an https address.');
        }
        $host = strtolower(trim($parts['host'], '[]'));

        $tooLarge = false;
        $cap = function () use (&$tooLarge) {
            $tooLarge = true;
            throw new RuntimeException('Too large.');
        };
        try {
            $response = $call(Http::withOptions([
                'allow_redirects' => false,
                'on_headers' => fn (ResponseInterface $headers) => (int) $headers->getHeaderLine('Content-Length') > self::MAX_BYTES ? $cap() : null,
                'progress' => fn ($total, $downloaded) => $downloaded > self::MAX_BYTES ? $cap() : null,
            ])->connectTimeout(3)->timeout(5)->withUserAgent('PQC Tracker OIDC'));
        } catch (Throwable) {
            throw $tooLarge ? self::tooLarge() : self::unreachable($host);
        }

        if (strlen($response->body()) > self::MAX_BYTES) {
            throw self::tooLarge();
        }

        return $response;
    }

    private static function cacheKey(string $issuer): string
    {
        return 'oidc.discovery.'.hash('sha256', trim($issuer));
    }

    private static function isEndpoint(mixed $value): bool
    {
        return is_string($value) && strlen($value) <= 2048 && str_starts_with(strtolower($value), 'https://')
            && filter_var($value, FILTER_VALIDATE_URL) !== false;
    }

    private static function unreachable(string $host): OidcUnavailable
    {
        return new OidcUnavailable("The tracker could not reach {$host}: it did not answer in time, or its certificate is not trusted.");
    }

    private static function notAnIssuer(string $reason): OidcUnavailable
    {
        return new OidcUnavailable("The address entered is not an OIDC issuer: {$reason}.");
    }

    private static function tooLarge(): OidcUnavailable
    {
        return new OidcUnavailable('The discovery document is too large (over '.(self::MAX_BYTES / 1024).' KB).');
    }
}
