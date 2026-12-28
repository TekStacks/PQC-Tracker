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
 * Adds a stakeholder. Each email belongs to one stakeholder.
 */
class CreateStakeholder extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @param  array<string, mixed>  $data  the fields in Stakeholder::FIELDS; anything else is ignored
     *
     * @throws AuthorizationException without stakeholders.edit
     * @throws ValidationException
     */
    public function handle(Actor $actor, array $data): Stakeholder
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'stakeholders.edit'));

        $valid = StakeholderRules::validate($data);

        return $this->transaction(function () use ($actor, $valid): Stakeholder {
            $stakeholder = new Stakeholder;
            $stakeholder->forceFill($valid)->save();

            $this->record($actor, $stakeholder, 'stakeholder.created', "Added stakeholder {$stakeholder->name}", [],
                array_filter($stakeholder->auditValues(), fn (mixed $value): bool => $value !== null));

            return $stakeholder;
        });
    }
}
