<?php

namespace App\Livewire;

use App\Actions\Stakeholders\CreateStakeholder;
use App\Livewire\Concerns\WorksOnItems;
use App\Livewire\Forms\StakeholderForm;
use App\Queries\Stakeholders\ListStakeholders;
use App\Support\Abilities\Permission;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The stakeholders list: the active ones, or only the deactivated, with how many items and vendors each is assigned
 * to. Each opens its page. An Editor adds a stakeholder here.
 */
class StakeholdersPage extends Component
{
    use WorksOnItems;

    public const string DEACTIVATED = 'deactivated';

    /** Which stakeholders to list: blank for the active ones, or DEACTIVATED. */
    #[Url]
    public string $show = '';

    public StakeholderForm $form;

    public function mount(): void
    {
        $this->actor();
    }

    /**
     * Adds the stakeholder and opens their page.
     */
    public function create(): void
    {
        try {
            $stakeholder = app(CreateStakeholder::class)->handle($this->actor(), $this->form->all());
        } catch (ValidationException $e) {
            throw $this->onForm($e);
        } catch (AuthorizationException) {
            abort(403, 'Not allowed.');
        }

        session()->flash('status', "Added {$stakeholder->name}.");
        $this->redirectRoute('stakeholders.show', $stakeholder->id);
    }

    public function render(): View
    {
        $actor = $this->actor();
        $deactivated = $this->show === self::DEACTIVATED;

        return view('livewire.stakeholders-page', [
            'stakeholders' => app(ListStakeholders::class)->handle($actor, $deactivated),
            'filter' => $deactivated ? self::DEACTIVATED : '',
            'filters' => ['' => 'Active', self::DEACTIVATED => 'Deactivated'],
            'canEdit' => app(Permission::class)->allows($actor, 'stakeholders.edit'),
        ]);
    }
}
