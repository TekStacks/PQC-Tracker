<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\User;
use Closure;
use Illuminate\Validation\Rule;

/**
 * The rules a user's name, email and role meet, with the messages people see. One email is one account, whatever its
 * letter case.
 */
final class UserRules
{
    /**
     * @param  User|null  $ignore  the user being saved, whose own email does not count as taken
     * @return array<string, list<mixed>>
     */
    public static function rules(?User $ignore = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', function (string $attribute, string $value, Closure $fail) use ($ignore): void {
                if (User::query()->when($ignore, fn ($query) => $query->whereKeyNot($ignore->getKey()))->whereRaw('lower(email) = ?', [$value])->exists()) {
                    $fail('A user with that email already exists.');
                }
            }],
            'role' => ['required', Rule::enum(Role::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'name.required' => 'Enter a name.',
            'email.required' => 'Enter an email address.',
            'email.email' => 'Enter a valid email address.',
            'role.required' => 'Choose a role.',
        ];
    }
}
