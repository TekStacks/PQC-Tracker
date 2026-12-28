<?php

namespace App\Actions\Users;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Enums\Role;
use App\Exceptions\ActionRefused;
use App\Models\User;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\UserRules;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Changes a user's name, email, role and whether they are shown the welcome card. One email is one account, whatever its letter case, and taking the Admin role
 * away follows the rules that keep an Admin. Saving the same values writes nothing.
 */
class UpdateUser extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @param  array<string, mixed>  $data  name, email, role (a Role value) and show_welcome, kept when left out
     * @return bool whether it changed
     *
     * @throws AuthorizationException without users.update
     * @throws ValidationException
     * @throws ActionRefused when the role change would leave no one able to manage the tracker
     */
    public function handle(Actor $actor, User $user, array $data): bool
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'users.update'));

        $data['email'] = Str::lower(trim((string) ($data['email'] ?? '')));
        $data['name'] = trim((string) ($data['name'] ?? ''));

        $valid = Validator::make($data, UserRules::rules($user), UserRules::messages())->validate();

        $role = Role::from($valid['role']);
        $showWelcome = (bool) ($data['show_welcome'] ?? $user->show_welcome);
        $before = ['name' => $user->name, 'email' => Str::lower((string) $user->email), 'role' => $user->role?->label(), 'show_welcome' => $user->show_welcome];
        $after = ['name' => $valid['name'], 'email' => $valid['email'], 'role' => $role->label(), 'show_welcome' => $showWelcome];
        $changed = array_keys(array_diff_assoc($after, $before));

        if ($changed === []) {
            return false;
        }

        return $this->transaction(function () use ($actor, $user, $role, $valid, $showWelcome, $before, $after, $changed): bool {
            if ($user->role === Role::Admin && $role !== Role::Admin) {
                KeepsAnAdmin::check($actor, $user, 'demoted');
            }

            $user->forceFill(['name' => $valid['name'], 'email' => $valid['email'], 'role' => $role, 'show_welcome' => $showWelcome])->save();

            $only = array_flip($changed);
            $this->record($actor, $user, 'user.updated', "Updated {$user->email}: ".implode(', ', $changed),
                array_intersect_key($before, $only), array_intersect_key($after, $only));

            return true;
        });
    }
}
