<?php

namespace App\Livewire\Forms;

use App\Models\Questionnaire;
use BackedEnum;
use Carbon\CarbonInterface;
use Livewire\Form;

/**
 * The questionnaire round fields as a person edits them. Every value is held as text.
 */
class QuestionnaireForm extends Form
{
    public string $round_label = '';

    public string $status = 'not_sent';

    public string $sent_on = '';

    public string $due_on = '';

    public string $received_on = '';

    public string $follow_up_on = '';

    public string $pqc_roadmap_on = '';

    /** `yes`, `no`, or blank for not known. */
    public string $hybrid_ml_kem = '';

    public string $summary = '';

    /**
     * Sets every field from the round as saved.
     */
    public function fillFrom(Questionnaire $round): void
    {
        foreach (array_keys(Questionnaire::FIELDS) as $field) {
            $value = $round->getAttribute($field);

            $this->{$field} = match (true) {
                $value === null => '',
                $value === true => 'yes',
                $value === false => 'no',
                $value instanceof BackedEnum => (string) $value->value,
                $value instanceof CarbonInterface => $value->toDateString(),
                default => (string) $value,
            };
        }
    }
}
