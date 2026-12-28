<?php

namespace App\Actions\Questionnaires;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Exceptions\ActionRefused;
use App\Models\Questionnaire;
use App\Models\Vendor;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\QuestionnaireRules;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Adds a questionnaire round to a vendor that is not retired.
 */
class CreateQuestionnaire extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @param  array<string, mixed>  $data  the fields in Questionnaire::FIELDS; anything else is ignored
     *
     * @throws AuthorizationException without questionnaires.edit
     * @throws ValidationException
     * @throws ActionRefused when the vendor is retired
     */
    public function handle(Actor $actor, Vendor $vendor, array $data): Questionnaire
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'questionnaires.edit'));

        $valid = QuestionnaireRules::validate($data);

        return $this->transaction(function () use ($actor, $vendor, $valid): Questionnaire {
            $vendor->refresh();

            if ($vendor->retired_at !== null) {
                throw new ActionRefused("{$vendor->name} is retired. Restore it before adding a round.");
            }

            $round = new Questionnaire;
            $round->forceFill([...$valid, 'vendor_id' => $vendor->id])->save();

            $this->record($actor, $round, 'questionnaire.created', "Added questionnaire round {$round->round_label} for {$vendor->name}", [],
                ['vendor' => $vendor->name, ...array_filter($round->auditValues(), fn (mixed $value): bool => $value !== null)]);

            return $round;
        });
    }
}
