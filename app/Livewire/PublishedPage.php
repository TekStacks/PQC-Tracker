<?php

namespace App\Livewire;

use App\Livewire\Concerns\WorksOnItems;
use App\Queries\Inventory\ListPublishedItems;
use App\Queries\Inventory\ShowPublishedFields;
use App\Support\PublishedFields;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The published view's list: published items with the visible fields only, as a table, and as cards on a phone,
 * searched and sorted on those fields. The search and sort live in the URL. Each item opens its published page.
 */
class PublishedPage extends Component
{
    use WorksOnItems;

    #[Url]
    public string $search = '';

    #[Url]
    public string $sort = '';

    #[Url]
    public string $direction = '';

    public function mount(): void
    {
        $this->actor();
    }

    /**
     * Sorts by the column, ascending, or flips the direction when the list is already sorted by it, the default
     * order's column included.
     */
    public function sortBy(string $column): void
    {
        $visible = app(ShowPublishedFields::class)->handle($this->actor());

        if (! in_array($column, $visible, true)) {
            return;
        }

        $this->direction = $this->sorted($visible) === $column && $this->direction !== 'desc' ? 'desc' : '';
        $this->sort = $column;
    }

    public function render(): View
    {
        $actor = $this->actor();
        $visible = app(ShowPublishedFields::class)->handle($actor);
        $sorted = $this->sorted($visible);

        return view('livewire.published-page', [
            'items' => app(ListPublishedItems::class)->handle($actor, $this->search, $sorted, $sorted !== null && $this->direction === 'desc'),
            'columns' => array_intersect_key(PublishedFields::choices(), array_flip($visible)),
            'sorted' => $sorted,
            'descending' => $sorted !== null && $this->direction === 'desc',
        ]);
    }

    /**
     * The column the list is sorted by: the chosen one when visible, else the system name when visible, else none.
     *
     * @param  list<string>  $visible
     */
    private function sorted(array $visible): ?string
    {
        return match (true) {
            in_array($this->sort, $visible, true) => $this->sort,
            in_array('system_name', $visible, true) => 'system_name',
            default => null,
        };
    }
}
