<?php

namespace App\Actions\Users;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Enums\Role;
use App\Models\User;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\Passwords;
use App\Support\UserRules;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Creates a local user with a starting password, which they must change at their first sign-in. One email is one
 * account, whatever its letter case.
 */
class CreateUser extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @param  array<string, mixed>  $data  name, email, role (a Role value) and password
     *
     * @throws AuthorizationException without users.create
     * @throws ValidationException
     */
    public function handle(Actor $actor, array $data): User
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'users.create'));

        $data['email'] = Str::lower(trim((string) ($data['email'] ?? '')));
        $data['name'] = trim((string) ($data['name'] ?? ''));

        $valid = Validator::make($data, [...UserRules::rules(), 'password' => Passwords::rules()],
            [...UserRules::messages(), ...Passwords::messages()])->validate();

        return $this->transaction(function () use ($actor, $valid): User {
            $user = new User(['name' => $valid['name'], 'email' => $valid['email'], 'password' => $valid['password']]);
            $user->forceFill(['role' => Role::from($valid['role']), 'active' => true, 'must_change_password' => true])->save();

            $this->record($actor, $user, 'user.created', "Created {$user->email} as {$user->role->label()}", [],
                ['name' => $user->name, 'email' => $user->email, 'role' => $user->role->label()]);

            return $user;
        });
    }
}
