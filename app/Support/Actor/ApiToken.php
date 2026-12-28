<?php

namespace App\Support\Actor;

/**
 * The API token a request came with, as the audit log names it.
 */
final readonly class ApiToken
{
    public function __construct(public string $id, public string $name) {}
}
