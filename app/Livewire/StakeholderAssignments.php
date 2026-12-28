<?php

namespace App\Livewire;

use App\Actions\Stakeholders\AssignStakeholder;
use App\Actions\Stakeholders\UnassignStakeholder;
use App\Exceptions\ActionRefused;
use App\Livewire\Concerns\WorksOnItems;
use App\Models\Item;
use App\Models\Vendor;
use App\Queries\Inventory\FindItem;
use App\Queries\Inventory\FindVendor;
use App\Queries\Stakeholders\AssignedStakeholders;
use App\Queries\Stakeholders\FindStakeholder;
use App\Queries\Stakeholders\ListStakeholders;
use App\Support\Abilities\Permission;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The stakeholders assigned to one item or vendor, as a section of its page. An Editor assigns an active stakeholder
 * and removes any; a Viewer reads the list.
 */
class StakeholderAssignments extends Component
{
    use WorksOnItems;

    /** Whether the page is an item's or a vendor's: `item` or `vendor`. */
    #[Locked]
    public string $kind;

    #[Locked]
    public int $subjectId;

    /** The stakeholder to assign, by id. */
    public string $assign = '';

    /** What the last assignment or removal did. */
    public ?string $notice = null;

    public ?string $refusal = null;

    public function mount(string $kind, int $subjectId): void
    {
        abort_unless(in_array($kind, ['item', 'vendor'], true), 404);
        $this->kind = $kind;
        $this->subjectId = $subjectId;
    }

    public function assignStakeholder(): void
    {
        $this->clearMessages();

        if (! ctype_digit($this->assign)) {
            $this->focus("#{$this->kind}-assign-stakeholder");

            throw ValidationException::withMessages(['assign' => 'Choose a stakeholder.']);
        }

        $stakeholder = app(FindStakeholder::class)->handle($this->actor(), (int) $this->assign);

        if ($this->change(fn () => app(AssignStakeholder::class)->handle($this->actor(), $stakeholder, $this->subject()), "Assigned {$stakeholder->name}.")) {
            $this->assign = '';
        }
    }

    public function remove(int $stakeholderId): void
    {
        $this->clearMessages();
        $stakeholder = app(FindStakeholder::class)->handle($this->actor(), $stakeholderId);

        $this->change(fn () => app(UnassignStakeholder::class)->handle($this->actor(), $stakeholder, $this->subject()), "Removed {$stakeholder->name}.");
    }

    public function render(): View
    {
        $actor = $this->actor();
        $assigned = app(AssignedStakeholders::class)->handle($actor, $this->subject());
        $canEdit = app(Permission::class)->allows($actor, 'stakeholders.edit');
        $active = $canEdit ? app(ListStakeholders::class)->handle($actor) : null;

        return view('livewire.stakeholder-assignments', [
            'assigned' => $assigned,
            'canEdit' => $canEdit,
            'options' => $active?->diff($assigned)->pluck('name', 'id')->all() ?? [],
            'noneLeft' => $active?->isEmpty() ? 'There are no active stakeholders.' : 'Every active stakeholder is assigned.',
        ]);
    }

    private function subject(): Item|Vendor
    {
        return $this->kind === 'item'
            ? app(FindItem::class)->handle($this->actor(), $this->subjectId)
            : app(FindVendor::class)->handle($this->actor(), $this->subjectId);
    }

    /**
     * Runs a change and announces it; a refusal is shown instead, and a refused permission answers 403.
     *
     * @param  Closure(): mixed  $write
     * @return bool whether the change was made
     */
    private function change(Closure $write, string $notice): bool
    {
        try {
            $write();
        } catch (AuthorizationException) {
            abort(403, 'Not allowed.');
        } catch (ActionRefused $e) {
            $this->refusal = $e->getMessage();
            $this->focus("#{$this->kind}-stakeholders-status");

            return false;
        }

        $this->notice = $notice;
        $this->focus("#{$this->kind}-stakeholders-status");
        $this->dispatch('stakeholders-changed');

        return true;
    }

    private function clearMessages(): void
    {
        $this->notice = null;
        $this->refusal = null;
        $this->resetErrorBag();
    }
}
