<?php

namespace App\Actions\Questionnaires;

use App\Actions\Action;
use App\Actions\BrowserOnly;
use App\Models\Questionnaire;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\QuestionnaireRules;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Saves a questionnaire round's fields, its status included, which may move to any other. Saving the same values
 * writes nothing.
 */
class UpdateQuestionnaire extends Action implements BrowserOnly
{
    public function __construct(private Permission $permission) {}

    /**
     * @param  array<string, mixed>  $data  the fields in Questionnaire::FIELDS; anything else is ignored
     * @return bool whether it changed
     *
     * @throws AuthorizationException without questionnaires.edit
     * @throws ValidationException
     */
    public function handle(Actor $actor, Questionnaire $round, array $data): bool
    {
        $this->guard($actor, fn (): bool => $this->permission->allows($actor, 'questionnaires.edit'));

        $valid = QuestionnaireRules::validate($data);

        return $this->transaction(function () use ($actor, $round, $valid): bool {
            $round->refresh();

            $before = $round->auditValues();
            $round->forceFill($valid);
            $after = $round->auditValues();
            $changed = array_keys(array_filter($after, fn (mixed $value, string $field): bool => $value !== $before[$field], ARRAY_FILTER_USE_BOTH));

            if ($changed === []) {
                return false;
            }

            $round->save();

            $only = array_flip($changed);
            $this->record($actor, $round, 'questionnaire.updated',
                "Updated questionnaire round {$round->round_label} for {$round->vendor->name}: ".implode(', ', $changed),
                array_intersect_key($before, $only), array_intersect_key($after, $only));

            return true;
        });
    }
}
