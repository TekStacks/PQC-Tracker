<?php

namespace App\Auth\Oidc;

use App\Actions\Auth\RecordOidcDebug;
use App\Support\Actor\Actor;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\Cache;

/**
 * Collects what one Microsoft sign-in learned, and while debug is on, keeps it for the Settings page and turns debug
 * off, so only one sign-in is kept.
 *
 * Only claims from a token that passed every check are kept; tokens, the authorization code and the client secret
 * never reach this class.
 */
#[Scoped]
final class OidcDebug
{
    public const TTL_SECONDS = 300;

    private const KEY = 'oidc.debug';

    /** Claims that only serve the token checks. */
    private const DROPPED = ['nonce', 'at_hash', 'c_hash'];

    /** @var array<string, mixed>|null */
    private ?array $claims = null;

    private ?string $verdict = null;

    /** Starts a new attempt, forgetting anything an earlier one in this process collected. */
    public function begin(): void
    {
        $this->claims = null;
        $this->verdict = null;
    }

    /** @param  array<string, mixed>  $claims  the ID token's claims, after every check passed */
    public function checked(array $claims): void
    {
        // Plain arrays all the way down, since a cache that serializes brings no objects back.
        $this->claims = json_decode(json_encode(array_diff_key($claims, array_flip(self::DROPPED))), true);
    }

    /**
     * @param  string  $verdict  how the token's email was judged, or why it was not checked
     */
    public function verdict(string $verdict): void
    {
        $this->verdict = $verdict;
    }

    /**
     * Keeps the attempt when debug is on, and turns debug off.
     *
     * @param  Actor  $actor  who the sign-in ran as
     * @param  string  $outcome  what the person was shown
     * @param  string|null  $reason  the refusal's reason, when refused
     */
    public function record(Actor $actor, string $outcome, ?string $reason = null): void
    {
        $attempt = ['at' => now()->getTimestamp(), 'outcome' => $outcome, 'reason' => $reason, 'verdict' => $this->verdict, 'claims' => $this->claims];
        $this->begin();

        if (app(RecordOidcDebug::class)->handle($actor)) {
            Cache::put(self::KEY, $attempt, self::TTL_SECONDS);
        }
    }

    /** @return array{at: int, outcome: string, reason: string|null, verdict: string|null, claims: array<string, mixed>|null}|null */
    public function latest(): ?array
    {
        return Cache::get(self::KEY);
    }

    public function forget(): void
    {
        Cache::forget(self::KEY);
    }
}
