<?php

namespace App\Actions\Users;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\User;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Turns a user's access back on. Reactivating an active user writes nothing.
 */
class ReactivateUser extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @return bool whether it changed
     *
     * @throws AuthorizationException without users.update
     */
    public function handle(Actor $actor, User $user): bool
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'users.update'));

        if ($user->active) {
            return false;
        }

        $this->transaction(function () use ($actor, $user): void {
            $user->forceFill(['active' => true])->save();

            $this->record($actor, $user, 'user.reactivated', "Reactivated {$user->email}", ['active' => false], ['active' => true]);
        });

        return true;
    }
}
