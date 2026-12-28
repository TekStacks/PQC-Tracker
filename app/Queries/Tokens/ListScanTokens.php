<?php

namespace App\Queries\Tokens;

use App\Models\ScanToken;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;

/**
 * Every scan token with its maker, by name.
 */
class ListScanTokens
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @return Collection<int, ScanToken>
     *
     * @throws AuthorizationException without scan_tokens.manage
     */
    public function handle(Actor $actor): Collection
    {
        $this->ensurePermitted($this->permission->allows($actor, 'scan_tokens.manage'));

        return ScanToken::query()->with('maker')->orderBy('name')->orderBy('id')->get();
    }
}
