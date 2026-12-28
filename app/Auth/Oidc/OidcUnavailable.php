<?php

namespace App\Auth\Oidc;

use RuntimeException;

/**
 * The provider could not be read, with a message that is safe to show.
 */
class OidcUnavailable extends RuntimeException {}
