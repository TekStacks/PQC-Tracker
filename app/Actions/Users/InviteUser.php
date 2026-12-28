<?php

namespace App\Actions\Users;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Enums\Role;
use App\Models\User;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\Invitations;
use App\Support\UserRules;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Adds a user with no password and mails them an invitation. A mail failure leaves the user added.
 */
class InviteUser extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission, private Invitations $invitations) {}

    /**
     * @param  array<string, mixed>  $data  name, email and role (a Role value)
     * @return array{User, bool} the user, and whether the mail was sent
     *
     * @throws AuthorizationException without users.create
     * @throws ValidationException
     */
    public function handle(Actor $actor, array $data): array
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'users.create'));

        $data['email'] = Str::lower(trim((string) ($data['email'] ?? '')));
        $data['name'] = trim((string) ($data['name'] ?? ''));

        $valid = Validator::make($data, UserRules::rules(), UserRules::messages())->validate();

        [$user, $invitation] = $this->transaction(function () use ($actor, $valid): array {
            $user = new User(['name' => $valid['name'], 'email' => $valid['email']]);
            $user->forceFill(['role' => Role::from($valid['role']), 'active' => true])->save();

            $this->record($actor, $user, 'user.invited', "Invited {$user->email} as {$user->role->label()}", [],
                ['name' => $user->name, 'email' => $user->email, 'role' => $user->role->label()]);

            return [$user, $this->invitations->prepare($user)];
        });

        return [$user, $this->invitations->send($user, $invitation)];
    }
}
