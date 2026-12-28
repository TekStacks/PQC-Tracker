<?php

namespace App\Auth\Oidc;

/**
 * The outcome of checking an issuer's discovery document, with a message for the person who asked.
 */
final readonly class DiscoveryResult
{
    public function __construct(public bool $found, public string $message) {}
}
