<?php

namespace App\Queries\Tokens;

use App\Models\ScanToken;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * One scan token by id.
 */
class FindScanToken
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without scan_tokens.manage
     * @throws ModelNotFoundException when no scan token has the id
     */
    public function handle(Actor $actor, int $id): ScanToken
    {
        $this->ensurePermitted($this->permission->allows($actor, 'scan_tokens.manage'));

        return ScanToken::query()->findOrFail($id);
    }
}
