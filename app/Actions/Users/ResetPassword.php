<?php

namespace App\Actions\Users;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\User;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Replaces a user's password with a temporary one they must change at their next sign-in, and ends their sessions.
 */
class ResetPassword extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @return string the temporary password, to show once to whoever reset it
     *
     * @throws AuthorizationException without users.update
     */
    public function handle(Actor $actor, User $user): string
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'users.update'));

        $temporary = Str::password(16, symbols: false);

        $this->transaction(function () use ($actor, $user, $temporary): void {
            $user->forceFill(['password' => $temporary, 'must_change_password' => true])->save();
            DB::table(config('session.table'))->where('user_id', $user->id)->delete();

            $this->record($actor, $user, 'user.password_reset', "Reset the password for {$user->email}");
        });

        return $temporary;
    }
}
