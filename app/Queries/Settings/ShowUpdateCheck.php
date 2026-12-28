<?php

namespace App\Queries\Settings;

use App\Models\UpdateCheck;
use App\Queries\ChecksPermission;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Whether the daily update check is on, as the Settings page shows it.
 */
class ShowUpdateCheck
{
    use ChecksPermission;

    public function __construct(private Permission $permission) {}

    /**
     * @throws AuthorizationException without settings.view
     */
    public function handle(Actor $actor): bool
    {
        $this->ensurePermitted($this->permission->allows($actor, 'settings.view'));

        return UpdateCheck::enabled();
    }
}
