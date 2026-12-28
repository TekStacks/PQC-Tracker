<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Role;
use App\Enums\SignInMethods;
use App\Enums\Theme;
use App\Support\Abilities\AbilityRegistry;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The column defaults, so a user made in code reads the same before and after it is saved.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'active' => true,
        'must_change_password' => false,
        'show_welcome' => true,
    ];

    /**
     * The abilities this user's role holds; none without a role.
     *
     * @return list<string>
     */
    public function abilities(): array
    {
        return $this->role?->permissions(app(AbilityRegistry::class)) ?? [];
    }

    /**
     * Whether this user has no way to sign in yet.
     */
    public function awaitsInvite(): bool
    {
        return $this->password === null && $this->external_id === null;
    }

    /**
     * How this user can sign in, from whether a password and an external id are set; null when neither is.
     */
    public function signInMethods(): ?SignInMethods
    {
        $password = $this->password !== null;
        $microsoft = $this->external_id !== null;

        return match (true) {
            $password && $microsoft => SignInMethods::Both,
            $password => SignInMethods::Password,
            $microsoft => SignInMethods::Microsoft,
            default => null,
        };
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'theme' => Theme::class,
            'role' => Role::class,
            'active' => 'boolean',
            'last_signed_in_at' => 'datetime',
            'must_change_password' => 'boolean',
            'show_welcome' => 'boolean',
        ];
    }
}
