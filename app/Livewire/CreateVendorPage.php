<?php

namespace App\Livewire;

use App\Actions\Inventory\CreateVendor;
use App\Enums\VendorRole;
use App\Livewire\Concerns\WorksOnItems;
use App\Livewire\Forms\VendorForm;
use App\Support\Abilities\Permission;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * The new vendor page: the vendor fields as an empty form. Creating the vendor opens its page.
 */
class CreateVendorPage extends Component
{
    use WorksOnItems;

    public VendorForm $form;

    public function mount(): void
    {
        abort_unless(app(Permission::class)->allows($this->actor(), 'vendors.edit'), 403, 'Not allowed.');
    }

    public function save(): void
    {
        try {
            $vendor = app(CreateVendor::class)->handle($this->actor(), $this->form->all());
        } catch (ValidationException $e) {
            throw $this->onForm($e);
        }

        session()->flash('status', "Created {$vendor->name}.");
        $this->redirectRoute('vendors.show', $vendor->id);
    }

    public function render(): View
    {
        return view('livewire.create-vendor-page', ['roles' => VendorRole::cases()]);
    }
}
