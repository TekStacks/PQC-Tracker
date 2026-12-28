<?php

namespace App\Actions\Stakeholders;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\Stakeholder;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\StakeholderRules;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Saves a stakeholder's fields. Saving the same values writes nothing. Input without the digest leaves it as it is;
 * turning the digest on or off clears when they unsubscribed.
 */
class UpdateStakeholder extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @param  array<string, mixed>  $data  the fields in Stakeholder::FIELDS; anything else is ignored, and a missing
     *                                      `digest_enabled` keeps the digest as saved
     * @return bool whether it changed
     *
     * @throws AuthorizationException without stakeholders.edit
     * @throws ValidationException
     */
    public function handle(Actor $actor, Stakeholder $stakeholder, array $data): bool
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'stakeholders.edit'));

        $valid = StakeholderRules::validate($data, $stakeholder);

        return $this->transaction(function () use ($actor, $stakeholder, $data, $valid): bool {
            $stakeholder->refresh();

            if (! array_key_exists('digest_enabled', $data)) {
                $valid['digest_enabled'] = $stakeholder->digest_enabled;
            }

            $before = $stakeholder->auditValues();
            $stakeholder->forceFill($valid);
            $after = $stakeholder->auditValues();
            $changed = array_keys(array_filter($after, fn (mixed $value, string $field): bool => $value !== $before[$field], ARRAY_FILTER_USE_BOTH));

            if ($changed === []) {
                return false;
            }

            if (in_array('digest_enabled', $changed, true)) {
                $stakeholder->unsubscribed_at = null;
            }
            $stakeholder->save();

            $only = array_flip($changed);
            $this->record($actor, $stakeholder, 'stakeholder.updated', "Updated stakeholder {$stakeholder->name}: ".implode(', ', $changed),
                array_intersect_key($before, $only), array_intersect_key($after, $only));

            return true;
        });
    }
}
