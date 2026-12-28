<?php

namespace App\Actions\Users;

use App\Enums\Role;
use App\Exceptions\ActionRefused;
use App\Models\OidcSettings;
use App\Models\User;
use App\Support\Actor\Actor;

/**
 * The rules that keep someone able to manage the tracker when a user is deactivated or loses the Admin role: nobody
 * does it to themselves, the last active Admin keeps it, and while only Microsoft sign-in is allowed, so does the last
 * active Admin linked to Microsoft. Call it inside the action's transaction so the counts match the write.
 */
final class KeepsAnAdmin
{
    /**
     * @param  string  $change  'deactivated' or 'demoted'
     *
     * @throws ActionRefused when the change would break a rule
     */
    public static function check(Actor $actor, User $user, string $change): void
    {
        if ($actor->person?->is($user)) {
            throw new ActionRefused($change === 'deactivated' ? 'You cannot deactivate yourself.' : 'You cannot remove your own Admin role.');
        }

        if ($user->role !== Role::Admin || ! $user->active) {
            return;
        }

        $others = User::query()->whereKeyNot($user->getKey())->where('role', Role::Admin->value)->where('active', true);

        if (! (clone $others)->exists()) {
            throw new ActionRefused("The last active Admin cannot be {$change}.");
        }

        $settings = OidcSettings::current();
        if ($settings?->only_way_in && $user->external_id !== null && ! $others->whereNotNull('external_id')->exists()) {
            $label = $settings->label();

            throw new ActionRefused("While only {$label} sign-in is allowed, the last active Admin linked to {$label} cannot be {$change}.");
        }
    }
}
