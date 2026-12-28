<?php

namespace App\Livewire;

use App\Livewire\Concerns\WorksOnItems;
use App\Queries\Inventory\FindPublishedItem;
use App\Support\PublishedFields;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One published item's page: its visible fields only, read only. An item that is not published, or is retired, is
 * not found.
 */
class PublishedItemPage extends Component
{
    use WorksOnItems;

    #[Locked]
    public int $itemId;

    public function mount(int $itemId): void
    {
        $this->itemId = $itemId;
        app(FindPublishedItem::class)->handle($this->actor(), $itemId);
    }

    public function render(): View
    {
        return view('livewire.published-item-page', [
            'item' => app(FindPublishedItem::class)->handle($this->actor(), $this->itemId),
            'labels' => PublishedFields::choices(),
        ]);
    }
}
