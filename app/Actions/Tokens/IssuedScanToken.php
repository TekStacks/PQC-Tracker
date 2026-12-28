<?php

namespace App\Actions\Tokens;

use App\Models\ScanToken;
use SensitiveParameter;

/**
 * A scan token just made, with its secret. The secret exists only here: it is shown to the Admin once and stored
 * nowhere.
 */
final readonly class IssuedScanToken
{
    public function __construct(public ScanToken $token, #[SensitiveParameter] public string $secret) {}
}
