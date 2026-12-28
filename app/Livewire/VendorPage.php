<?php

namespace App\Livewire;

use App\Actions\Inventory\MergeVendor;
use App\Actions\Inventory\RestoreVendor;
use App\Actions\Inventory\RetireVendor;
use App\Actions\Inventory\UpdateVendor;
use App\Enums\VendorRole;
use App\Exceptions\ActionRefused;
use App\Livewire\Concerns\WorksOnItems;
use App\Livewire\Forms\VendorForm;
use App\Models\Vendor;
use App\Queries\Inventory\FindVendor;
use App\Queries\Inventory\ListActiveVendors;
use App\Support\Abilities\Permission;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One vendor's page: its details, questionnaire rounds, stakeholders and active items. An Editor edits the details against the version the page
 * loaded, retires or restores the vendor, and merges it into another; a Viewer reads it.
 */
class VendorPage extends Component
{
    use WorksOnItems;

    #[Locked]
    public int $vendorId;

    /** The vendor's version when the page loaded it. */
    #[Locked]
    public int $version = 0;

    public VendorForm $form;

    /** The vendor to merge this one into, by id. */
    public string $mergeInto = '';

    /** What the page did last outside the form, such as retiring the vendor, shown at the top. */
    public ?string $notice = null;

    /** What the last save did, shown beside the Save button; why a change was refused, shown at the top. */
    public ?string $status = null;

    public ?string $refusal = null;

    public function mount(int $vendorId): void
    {
        $this->vendorId = $vendorId;
        $this->load($this->find());
        $this->notice = session('status');
    }

    /**
     * Saves the form. A refusal is shown on the page; when the vendor changed since it was loaded, the page reloads it.
     */
    public function save(): void
    {
        $this->clearMessages();

        try {
            $changed = app(UpdateVendor::class)->handle($this->actor(), $this->find(), $this->form->all(), $this->version);
        } catch (ActionRefused $e) {
            $this->refuse($e);
            $current = $this->find();

            if ($current->version !== $this->version) {
                $this->load($current);
            }

            return;
        } catch (ValidationException $e) {
            throw $this->onForm($e);
        }

        $this->load($this->find());
        $this->status = $changed ? 'Saved.' : 'Nothing changed.';
    }

    public function retire(): void
    {
        $this->clearMessages();

        try {
            app(RetireVendor::class)->handle($this->actor(), $this->find());
        } catch (ActionRefused $e) {
            $this->refuse($e);

            return;
        }

        $this->load($this->find());
        $this->dispatch('vendor-retirement-changed');
        $this->notice = 'Retired.';
        $this->focus('#vendor-notice');
    }

    public function restore(): void
    {
        $this->clearMessages();

        try {
            app(RestoreVendor::class)->handle($this->actor(), $this->find());
        } catch (ActionRefused $e) {
            $this->refuse($e);

            return;
        }

        $this->load($this->find());
        $this->dispatch('vendor-retirement-changed');
        $this->notice = 'Restored.';
        $this->focus('#vendor-notice');
    }

    /**
     * Merges this vendor into the one chosen and opens that vendor's page.
     */
    public function merge(): void
    {
        $this->clearMessages();
        $actor = $this->actor();
        $from = $this->find();
        abort_unless(app(Permission::class)->allows($actor, 'vendors.edit'), 403, 'Not allowed.');

        if (! ctype_digit($this->mergeInto)) {
            $this->focus('#vendor-merge-into');

            throw ValidationException::withMessages(['mergeInto' => 'Choose the vendor to merge into.']);
        }

        $into = app(FindVendor::class)->handle($actor, (int) $this->mergeInto);

        try {
            app(MergeVendor::class)->handle($actor, $from, $into);
        } catch (ActionRefused $e) {
            $this->refuse($e);

            return;
        }

        session()->flash('status', "Merged {$from->name} into {$into->name}.");
        $this->redirectRoute('vendors.show', $into->id);
    }

    public function render(): View
    {
        $actor = $this->actor();
        $vendor = $this->find();
        $canEdit = app(Permission::class)->allows($actor, 'vendors.edit');

        return view('livewire.vendor-page', [
            'vendor' => $vendor,
            'canEdit' => $canEdit,
            'canSeeQuestionnaires' => app(Permission::class)->allows($actor, 'questionnaires.view'),
            'canSeeStakeholders' => app(Permission::class)->allows($actor, 'stakeholders.view'),
            'roles' => VendorRole::cases(),
            'mergeTargets' => $canEdit && $vendor->retired_at === null
                ? app(ListActiveVendors::class)->handle($actor)->reject(fn (Vendor $other): bool => $other->is($vendor))->pluck('name', 'id')->all()
                : [],
        ]);
    }

    private function find(): Vendor
    {
        return app(FindVendor::class)->handle($this->actor(), $this->vendorId);
    }

    private function load(Vendor $vendor): void
    {
        $this->form->fillFrom($vendor);
        $this->version = $vendor->version;
        $this->resetErrorBag();
    }

    private function clearMessages(): void
    {
        $this->notice = null;
        $this->status = null;
        $this->refusal = null;
    }

    private function refuse(ActionRefused $e): void
    {
        $this->refusal = $e->getMessage();
        $this->focus('#vendor-refusal');
    }
}
