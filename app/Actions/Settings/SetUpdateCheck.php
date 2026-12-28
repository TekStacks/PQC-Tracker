<?php

namespace App\Actions\Settings;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\UpdateCheck;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Turns the daily update check on or off. Off, no request is made and no notice shows. Setting it as it already is
 * writes nothing.
 */
class SetUpdateCheck extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @return bool whether it changed
     *
     * @throws AuthorizationException without settings.update
     */
    public function handle(Actor $actor, bool $on): bool
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'settings.update'));

        $check = UpdateCheck::current() ?? new UpdateCheck;
        if ($check->enabled === $on) {
            return false;
        }

        $this->transaction(function () use ($actor, $check, $on): void {
            $check->forceFill(['enabled' => $on])->save();

            $this->record($actor, $check, $on ? 'update_check.on' : 'update_check.off',
                ($on ? 'Turned on' : 'Turned off').' the daily update check', ['enabled' => ! $on], ['enabled' => $on]);
        });

        return true;
    }
}
