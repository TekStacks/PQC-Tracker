<?php

namespace App\Livewire;

use App\Actions\Digest\ResubscribeToDigest;
use App\Actions\Stakeholders\AssignStakeholder;
use App\Actions\Stakeholders\DeactivateStakeholder;
use App\Actions\Stakeholders\RestoreStakeholder;
use App\Actions\Stakeholders\UnassignStakeholder;
use App\Actions\Stakeholders\UpdateStakeholder;
use App\Exceptions\ActionRefused;
use App\Livewire\Concerns\WorksOnItems;
use App\Livewire\Forms\StakeholderForm;
use App\Models\Item;
use App\Models\Stakeholder;
use App\Models\Vendor;
use App\Queries\Inventory\FindItem;
use App\Queries\Inventory\FindVendor;
use App\Queries\Inventory\ListActiveVendors;
use App\Queries\Inventory\ListItems;
use App\Queries\Stakeholders\FindStakeholder;
use App\Support\Abilities\Permission;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One stakeholder's page: their details and the items and vendors they are assigned to. An Editor edits the details,
 * deactivates or restores them, turns their digest back on after they unsubscribed, and assigns or removes items and
 * vendors; a Viewer reads it.
 */
class StakeholderPage extends Component
{
    use WorksOnItems;

    #[Locked]
    public int $stakeholderId;

    public StakeholderForm $form;

    /** The digest switch as saved when the form was last filled, so a save sends it only once the Editor changes it. */
    #[Locked]
    public bool $digestAsLoaded = true;

    /** The item to assign, by id. */
    public string $assignItem = '';

    /** The vendor to assign, by id. */
    public string $assignVendor = '';

    /** What the page did last outside the form, such as deactivating the stakeholder. */
    public ?string $notice = null;

    /** What the last save did, shown beside the Save button. */
    public ?string $status = null;

    /** Why the last change was refused. */
    public ?string $refusal = null;

    /** The section the notice or refusal shows in, `items` or `vendors`; none shows it at the top. */
    public ?string $section = null;

    public function mount(int $stakeholderId): void
    {
        $this->stakeholderId = $stakeholderId;
        $this->fillForm();
        $this->notice = session('status');
    }

    public function save(): void
    {
        $this->clearMessages();

        try {
            $data = $this->form->all();
            if ($data['digest_enabled'] === $this->digestAsLoaded) {
                unset($data['digest_enabled']);
            }
            $changed = $this->attempt(fn () => app(UpdateStakeholder::class)->handle($this->actor(), $this->find(), $data));
        } catch (ValidationException $e) {
            throw $this->onForm($e);
        }

        $this->fillForm();
        $this->status = $changed ? 'Saved.' : 'Nothing changed.';
    }

    public function deactivate(): void
    {
        $this->change(fn () => app(DeactivateStakeholder::class)->handle($this->actor(), $this->find()), 'Deactivated.');
    }

    public function restore(): void
    {
        $this->change(fn () => app(RestoreStakeholder::class)->handle($this->actor(), $this->find()), 'Restored.');
    }

    public function resubscribe(): void
    {
        if ($this->change(fn () => app(ResubscribeToDigest::class)->handle($this->actor(), $this->find()), 'Digest turned back on.')) {
            $this->form->digest_enabled = true;
            $this->digestAsLoaded = true;
        }
    }

    public function assignToItem(): void
    {
        $item = $this->chosen('assignItem', 'Choose an item.', fn (int $id): Item => app(FindItem::class)->handle($this->actor(), $id));

        if ($this->change(fn () => app(AssignStakeholder::class)->handle($this->actor(), $this->find(), $item), "Assigned to {$item->distinctLabel()}.", 'items')) {
            $this->assignItem = '';
        }
    }

    public function assignToVendor(): void
    {
        $vendor = $this->chosen('assignVendor', 'Choose a vendor.', fn (int $id): Vendor => app(FindVendor::class)->handle($this->actor(), $id));

        if ($this->change(fn () => app(AssignStakeholder::class)->handle($this->actor(), $this->find(), $vendor), "Assigned to {$vendor->name}.", 'vendors')) {
            $this->assignVendor = '';
        }
    }

    public function removeItem(int $itemId): void
    {
        $item = app(FindItem::class)->handle($this->actor(), $itemId);
        $this->change(fn () => app(UnassignStakeholder::class)->handle($this->actor(), $this->find(), $item), "Removed from {$item->distinctLabel()}.", 'items');
    }

    public function removeVendor(int $vendorId): void
    {
        $vendor = app(FindVendor::class)->handle($this->actor(), $vendorId);
        $this->change(fn () => app(UnassignStakeholder::class)->handle($this->actor(), $this->find(), $vendor), "Removed from {$vendor->name}.", 'vendors');
    }

    public function render(): View
    {
        $actor = $this->actor();
        $stakeholder = $this->find();
        $canEdit = app(Permission::class)->allows($actor, 'stakeholders.edit');
        $canAssign = $canEdit && $stakeholder->deactivated_at === null;

        $items = $canAssign ? app(ListItems::class)->handle($actor) : null;
        $vendors = $canAssign ? app(ListActiveVendors::class)->handle($actor) : null;

        return view('livewire.stakeholder-page', [
            'stakeholder' => $stakeholder,
            'canEdit' => $canEdit,
            'canAssign' => $canAssign,
            'itemOptions' => $items?->diff($stakeholder->items)
                ->mapWithKeys(fn (Item $item): array => [$item->id => $item->distinctLabel()])->sort(SORT_NATURAL | SORT_FLAG_CASE)->all() ?? [],
            'vendorOptions' => $vendors?->diff($stakeholder->vendors)->pluck('name', 'id')->all() ?? [],
            'noItemsLeft' => $items?->isEmpty() ? 'There are no items.' : 'Every item is assigned.',
            'noVendorsLeft' => $vendors?->isEmpty() ? 'There are no active vendors.' : 'Every active vendor is assigned.',
        ]);
    }

    /**
     * Sets the form from the stakeholder as saved.
     */
    private function fillForm(): void
    {
        $stakeholder = $this->find();
        $this->form->fillFrom($stakeholder);
        $this->digestAsLoaded = $stakeholder->digest_enabled;
    }

    private function find(): Stakeholder
    {
        return app(FindStakeholder::class)->handle($this->actor(), $this->stakeholderId);
    }

    /**
     * Runs a change and announces it in the section's status, or at the top without one; a refusal is shown there
     * instead.
     *
     * @param  Closure(): mixed  $write
     * @param  'items'|'vendors'|null  $section
     * @return bool whether the change was made
     */
    private function change(Closure $write, string $notice, ?string $section = null): bool
    {
        $this->clearMessages();
        $this->section = $section;

        try {
            $this->attempt($write);
        } catch (ActionRefused $e) {
            $this->refusal = $e->getMessage();
            $this->focus($section === null ? '#stakeholder-refusal' : "#stakeholder-{$section}-status");

            return false;
        }

        $this->notice = $notice;
        $this->focus($section === null ? '#stakeholder-notice' : "#stakeholder-{$section}-status");

        return true;
    }

    /**
     * Runs a write, answering a refused permission with a 403.
     *
     * @template T
     *
     * @param  Closure(): T  $write
     * @return T
     */
    private function attempt(Closure $write): mixed
    {
        try {
            return $write();
        } catch (AuthorizationException) {
            abort(403, 'Not allowed.');
        }
    }

    /**
     * The record a picker names, found by id; none chosen is an error on the picker.
     *
     * @template T
     *
     * @param  Closure(int): T  $find
     * @return T
     *
     * @throws ValidationException when nothing is chosen
     */
    private function chosen(string $picker, string $message, Closure $find): mixed
    {
        $this->clearMessages();

        if (! ctype_digit($this->{$picker})) {
            $this->focus('#stakeholder-'.($picker === 'assignItem' ? 'item' : 'vendor'));

            throw ValidationException::withMessages([$picker => $message]);
        }

        return $find((int) $this->{$picker});
    }

    private function clearMessages(): void
    {
        $this->notice = null;
        $this->status = null;
        $this->refusal = null;
        $this->section = null;
        $this->resetErrorBag();
    }
}
