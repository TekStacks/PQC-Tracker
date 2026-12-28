<?php

namespace App\Livewire\Forms;

use App\Models\Stakeholder;
use Livewire\Form;

/**
 * The stakeholder fields as a person edits them, held as typed and not yet cleaned.
 */
class StakeholderForm extends Form
{
    public string $name = '';

    public string $email = '';

    public string $title = '';

    public bool $digest_enabled = true;

    /**
     * Sets every field from the stakeholder as saved.
     */
    public function fillFrom(Stakeholder $stakeholder): void
    {
        $this->name = $stakeholder->name;
        $this->email = $stakeholder->email;
        $this->title = (string) $stakeholder->title;
        $this->digest_enabled = $stakeholder->digest_enabled;
    }
}
