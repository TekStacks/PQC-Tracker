<?php

namespace App\Queries;

use Illuminate\Auth\Access\AuthorizationException;

/**
 * The refusal every query shares: a query checks the Actor's ability before it looks anything up.
 *
 * @api
 */
trait ChecksPermission
{
    /**
     * @throws AuthorizationException
     */
    protected function ensurePermitted(bool $permitted): void
    {
        if (! $permitted) {
            throw new AuthorizationException;
        }
    }
}
