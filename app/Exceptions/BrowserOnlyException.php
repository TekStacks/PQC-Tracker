<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A browser only action was called through the API. Carries the page that does it in the browser.
 */
class BrowserOnlyException extends RuntimeException
{
    public function __construct(string $action, public readonly ?string $url = null)
    {
        parent::__construct("{$action} can only be done in the browser.");
    }
}
