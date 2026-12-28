<?php

namespace App\Livewire;

use App\Actions\Inventory\PublishItem;
use App\Actions\Inventory\RestoreItem;
use App\Actions\Inventory\RetireItem;
use App\Actions\Inventory\UpdateItem;
use App\Enums\Priority;
use App\Enums\RemediationStatus;
use App\Exceptions\ActionRefused;
use App\Livewire\Concerns\WorksOnItems;
use App\Livewire\Forms\ItemForm;
use App\Models\Item;
use App\Queries\Inventory\FindItem;
use App\Queries\Inventory\ItemHistory;
use App\Queries\Inventory\ListActiveVendors;
use App\Support\Abilities\Permission;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * One item's page: its Scan, Ownership and Remediation sections and its History. An Editor edits every field in place
 * and saves against the version the page loaded; a Viewer reads it. An Admin publishes or unpublishes it.
 */
class ItemPage extends Component
{
    use WorksOnItems;

    #[Locked]
    public int $itemId;

    /** The item's version when the page loaded it. */
    #[Locked]
    public int $version = 0;

    public ItemForm $form;

    /** What the page did before it opened here, such as creating the item, shown at the top. */
    public ?string $notice = null;

    /** What the last save did, shown beside the Save button; why it was refused, shown at the top. */
    public ?string $status = null;

    public ?string $refusal = null;

    /** What the last restore did, shown where the retired notice was. */
    public ?string $restored = null;

    public function mount(int $itemId): void
    {
        $this->itemId = $itemId;
        $this->load(app(FindItem::class)->handle($this->actor(), $itemId));
        $this->notice = session('status');
    }

    /**
     * Saves the form. A refusal is shown on the page; when the item changed since it was loaded, the page reloads it.
     */
    public function save(): void
    {
        $actor = $this->actor();
        $this->resetMessages();
        $item = app(FindItem::class)->handle($actor, $this->itemId);

        try {
            $changed = app(UpdateItem::class)->handle($actor, $item, $this->form->all(), $this->version);
        } catch (ActionRefused $e) {
            $this->refusal = $e->getMessage();
            $this->focus('#item-refusal');
            $current = app(FindItem::class)->handle($actor, $this->itemId);

            if ($current->version !== $this->version) {
                $this->load($current);
            }

            return;
        } catch (ValidationException $e) {
            throw $this->onForm($e);
        }

        $this->load(app(FindItem::class)->handle($actor, $this->itemId));
        $this->status = $changed ? 'Saved.' : 'Nothing changed.';
    }

    /**
     * Retires the item and reloads it.
     */
    public function retire(): void
    {
        $this->resetMessages();
        app(RetireItem::class)->handle($this->actor(), app(FindItem::class)->handle($this->actor(), $this->itemId));
        $this->load(app(FindItem::class)->handle($this->actor(), $this->itemId));
        $this->focus('#item-restore');
    }

    /**
     * Restores the item and reloads it; a refusal is shown at the top.
     */
    public function restore(): void
    {
        $this->resetMessages();

        try {
            app(RestoreItem::class)->handle($this->actor(), app(FindItem::class)->handle($this->actor(), $this->itemId));
        } catch (ActionRefused $e) {
            $this->refusal = $e->getMessage();
            $this->focus('#item-refusal');

            return;
        }

        $this->load(app(FindItem::class)->handle($this->actor(), $this->itemId));
        $this->restored = 'Restored.';
        $this->focus('#item-retire');
    }

    /**
     * Publishes or unpublishes the item, leaving the form as typed, and keeps focus on the button.
     */
    public function setPublished(bool $published): void
    {
        $this->resetMessages();
        app(PublishItem::class)->handle($this->actor(), app(FindItem::class)->handle($this->actor(), $this->itemId), $published);
        $this->focus('#item-publish');
    }

    /**
     * Re-renders the page, History included, after its stakeholders section assigns or removes someone.
     */
    #[On('stakeholders-changed')]
    public function stakeholdersChanged(): void {}

    public function render(): View
    {
        $actor = $this->actor();
        $item = app(FindItem::class)->handle($actor, $this->itemId);
        $canEdit = app(Permission::class)->allows($actor, 'items.edit');

        return view('livewire.item-page', [
            'item' => $item,
            'canEdit' => $canEdit,
            'canSeeStakeholders' => app(Permission::class)->allows($actor, 'stakeholders.view'),
            'canPublish' => app(Permission::class)->allows($actor, 'items.publish'),
            'history' => app(ItemHistory::class)->handle($actor, $item),
            'vendors' => $canEdit ? $this->vendorOptions($item) : [],
            'priorities' => Priority::cases(),
            'statuses' => RemediationStatus::cases(),
        ]);
    }

    private function resetMessages(): void
    {
        $this->notice = null;
        $this->status = null;
        $this->refusal = null;
        $this->restored = null;
    }

    private function load(Item $item): void
    {
        $this->form->fillFrom($item);
        $this->version = $item->version;
        $this->resetErrorBag();
    }

    /**
     * The vendors to pick from: the active ones, and the item's own vendor even once retired.
     *
     * @return array<int, string>
     */
    private function vendorOptions(Item $item): array
    {
        $options = app(ListActiveVendors::class)->handle($this->actor())->pluck('name', 'id')->all();

        if ($item->vendor !== null && ! isset($options[$item->vendor->id])) {
            $options[$item->vendor->id] = $item->vendor->name.' (retired)';
        }

        return $options;
    }
}
