<?php

namespace App\Livewire;

use App\Actions\Inventory\CreateItem;
use App\Enums\Priority;
use App\Enums\RemediationStatus;
use App\Exceptions\ActionRefused;
use App\Livewire\Concerns\WorksOnItems;
use App\Livewire\Forms\ItemForm;
use App\Queries\Inventory\ListActiveVendors;
use App\Support\Abilities\Permission;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * The new item page: the item page's sections as an empty form. Creating the item opens its page.
 */
class CreateItemPage extends Component
{
    use WorksOnItems;

    public ItemForm $form;

    /** Why the last save was refused, for the page's status line. */
    public ?string $refusal = null;

    public function mount(): void
    {
        abort_unless(app(Permission::class)->allows($this->actor(), 'items.edit'), 403, 'Not allowed.');
    }

    public function save(): void
    {
        $this->refusal = null;

        try {
            $item = app(CreateItem::class)->handle($this->actor(), $this->form->all());
        } catch (ActionRefused $e) {
            $this->refusal = $e->getMessage();
            $this->focus('#item-refusal');

            return;
        } catch (ValidationException $e) {
            throw $this->onForm($e);
        }

        session()->flash('status', "Created {$item->label()}.");
        $this->redirectRoute('items.show', $item->id);
    }

    public function render(): View
    {
        return view('livewire.create-item-page', [
            'item' => null,
            'canEdit' => true,
            'vendors' => app(ListActiveVendors::class)->handle($this->actor())->pluck('name', 'id')->all(),
            'priorities' => Priority::cases(),
            'statuses' => RemediationStatus::cases(),
        ]);
    }
}
