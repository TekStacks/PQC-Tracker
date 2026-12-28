<?php

namespace App\Actions\Users;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Exceptions\ActionRefused;
use App\Models\User;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Turns a user's access off and ends their open sessions at once, following the rules that keep an Admin.
 * Deactivating an inactive user writes nothing.
 */
class DeactivateUser extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @return bool whether it changed
     *
     * @throws AuthorizationException without users.update
     * @throws ActionRefused when it would leave no one able to manage the tracker
     */
    public function handle(Actor $actor, User $user): bool
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'users.update'));

        if (! $user->active) {
            return false;
        }

        $this->transaction(function () use ($actor, $user): void {
            KeepsAnAdmin::check($actor, $user, 'deactivated');

            $user->forceFill(['active' => false])->save();
            DB::table(config('session.table'))->where('user_id', $user->id)->delete();

            $this->record($actor, $user, 'user.deactivated', "Deactivated {$user->email}", ['active' => true], ['active' => false]);
        });

        return true;
    }
}
