<?php

namespace App\Queries\Settings;

use App\Models\UpdateCheck;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\AppVersion;

/**
 * The newer release to tell an Admin about: the latest version the site gave when it is ahead of this install, the
 * check is on and the Actor holds settings.update. Anyone else, an unstamped build or a current install gets null.
 */
class ShowUpdateNotice
{
    public function __construct(private Permission $permission, private AppVersion $running) {}

    public function handle(Actor $actor): ?string
    {
        if (! $this->permission->allows($actor, 'settings.update') || $this->running->version === null) {
            return null;
        }

        $check = UpdateCheck::current();
        $latest = $check?->enabled ? $check->latest_version : null;

        return $latest !== null && version_compare($latest, $this->running->version, '>') ? $latest : null;
    }
}
