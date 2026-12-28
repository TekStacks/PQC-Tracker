<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * An action refused a change its rules do not allow. The message is written for the person who asked.
 *
 * @api
 */
class ActionRefused extends RuntimeException {}
