<?php

namespace App\Console\Commands;

use App\Actions\Users\CreateUser;
use App\Actions\Users\ReactivateUser;
use App\Actions\Users\ResetPassword;
use App\Enums\Role;
use App\Models\User;
use App\Queries\Users\FindUserByEmail;
use App\Support\Actor\Actor;
use App\Support\Actor\Channel;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Creates a local user, resets a password or reactivates a user from the server, acting as the system.
 */
class TrackerUser extends Command
{
    protected $signature = 'tracker:user {action : create, reset-password or reactivate}';

    protected $description = 'Create a local user, reset a password or reactivate a user';

    public function handle(): int
    {
        $actor = Actor::system(Channel::Console, 'tracker:user');

        return match ($this->argument('action')) {
            'create' => $this->create($actor),
            'reset-password' => $this->resetPassword($actor),
            'reactivate' => $this->reactivate($actor),
            default => $this->refuse('Choose create, reset-password or reactivate.'),
        };
    }

    private function create(Actor $actor): int
    {
        $name = (string) $this->ask('Name');
        $email = (string) $this->ask('Email');
        $roles = array_map(fn (Role $role): string => $role->label(), Role::cases());
        $label = $this->choice('Role', $roles);
        $password = (string) $this->secret('Password (at least 12 characters)');
        $again = (string) $this->secret('Type the password again');

        if ($password !== $again) {
            return $this->refuse('The two passwords do not match.');
        }

        $role = Role::cases()[array_search($label, $roles, true)];

        try {
            $user = app(CreateUser::class)->handle($actor, ['name' => $name, 'email' => $email, 'role' => $role->value, 'password' => $password]);
        } catch (ValidationException $e) {
            return $this->refuse(...$e->validator->errors()->all());
        }

        $this->info("Created {$user->email} as {$role->label()}. They choose a new password when they sign in.");

        return self::SUCCESS;
    }

    private function resetPassword(Actor $actor): int
    {
        $user = $this->findUser($actor);
        if ($user === null) {
            return self::FAILURE;
        }

        $temporary = app(ResetPassword::class)->handle($actor, $user);

        $this->info("Temporary password for {$user->email}: {$temporary}");
        $this->line('They choose a new one when they sign in.');

        return self::SUCCESS;
    }

    private function reactivate(Actor $actor): int
    {
        $user = $this->findUser($actor);
        if ($user === null) {
            return self::FAILURE;
        }

        if (! app(ReactivateUser::class)->handle($actor, $user)) {
            $this->info("{$user->email} is already active. Nothing changed.");

            return self::SUCCESS;
        }

        $this->info("Reactivated {$user->email}.");

        return self::SUCCESS;
    }

    private function findUser(Actor $actor): ?User
    {
        $email = Str::lower(trim((string) $this->ask('Email')));

        try {
            return app(FindUserByEmail::class)->handle($actor, $email);
        } catch (ModelNotFoundException) {
            $this->refuse("No user has the email {$email}.");

            return null;
        }
    }

    private function refuse(string ...$messages): int
    {
        foreach ($messages as $message) {
            $this->error($message);
        }

        return self::FAILURE;
    }
}
