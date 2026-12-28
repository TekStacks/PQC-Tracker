<?php

namespace App\Support\Digest;

use Carbon\CarbonImmutable;

/**
 * One stakeholder's digest for a period: what changed on their items and vendors, and what is coming up. Each entry
 * names its item or vendor and links to it; it holds only what the mail shows.
 */
final readonly class Digest
{
    /**
     * @param  CarbonImmutable  $from  the first moment of the period
     * @param  list<array{label: string, url: string, lines: list<string>}>  $changes  one entry per item or vendor
     * @param  list<array{label: string, url: string, line: string}>  $comingUp
     */
    public function __construct(
        public CarbonImmutable $from,
        public array $changes,
        public array $comingUp,
    ) {}

    /**
     * Whether nothing changed and nothing is coming up, so there is nothing to send.
     */
    public function isEmpty(): bool
    {
        return $this->changes === [] && $this->comingUp === [];
    }
}
