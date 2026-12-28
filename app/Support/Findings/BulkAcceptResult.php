<?php

namespace App\Support\Findings;

/**
 * What a bulk accept did: how many findings landed, and each one left pending with why.
 */
final readonly class BulkAcceptResult
{
    /**
     * @param  list<array{finding: int, reason: string}>  $refused  the findings left pending, by id, in row order
     */
    public function __construct(public int $accepted, public array $refused) {}
}
