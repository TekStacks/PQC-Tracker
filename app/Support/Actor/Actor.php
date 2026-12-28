<?php

namespace App\Support\Actor;

use App\Models\User;

/**
 * Who holds the authority for a core call, in what capacity, and the channel it came through. The entry point
 * builds it; the core trusts it and never works it out from the request or the session.
 *
 * A user Actor is a person acting as themselves, in the browser or through an API token they own. A system Actor has
 * no person and names the process doing the work. A token Actor is a scan token, which has no person either.
 */
final readonly class Actor
{
    private function __construct(
        public ActorKind $kind,
        public Channel $channel,
        public ?User $person = null,
        public ?string $process = null,
        public ?ApiToken $token = null,
    ) {}

    public static function user(User $person, Channel $channel): self
    {
        return new self(ActorKind::User, $channel, $person);
    }

    /**
     * The token's owner on the API channel, carrying the token.
     */
    public static function api(User $person, ApiToken $token): self
    {
        return new self(ActorKind::User, Channel::Api, $person, token: $token);
    }

    /**
     * The token's owner on the queue channel, for work a token call started, still carrying the token.
     */
    public static function queuedApi(User $person, ApiToken $token): self
    {
        return new self(ActorKind::User, Channel::Queue, $person, token: $token);
    }

    /**
     * A scan token on the API channel. It has no person behind it: it belongs to the tracker.
     */
    public static function scanToken(ApiToken $token): self
    {
        return new self(ActorKind::Token, Channel::Api, token: $token);
    }

    /**
     * A scan token on the queue channel, for work its request started.
     */
    public static function queuedScanToken(ApiToken $token): self
    {
        return new self(ActorKind::Token, Channel::Queue, token: $token);
    }

    public static function system(Channel $channel, string $process): self
    {
        return new self(ActorKind::System, $channel, process: $process);
    }
}
