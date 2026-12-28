<?php

namespace App\Livewire;

use App\Livewire\Concerns\WorksOnItems;
use App\Queries\Inventory\ListVendors;
use App\Support\Abilities\Permission;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The vendors list: the active vendors with their role and active item count, or only the flagged or retired ones,
 * as a table and as cards on a phone. Each vendor opens its page.
 */
class VendorsPage extends Component
{
    use WorksOnItems;

    /** Which vendors to list: blank for the active ones, ListVendors::FLAGGED or ListVendors::RETIRED. */
    #[Url]
    public string $show = '';

    public function mount(): void
    {
        $this->actor();
    }

    public function render(): View
    {
        $actor = $this->actor();
        $filter = in_array($this->show, [ListVendors::FLAGGED, ListVendors::RETIRED], true) ? $this->show : null;

        return view('livewire.vendors-page', [
            'vendors' => app(ListVendors::class)->handle($actor, $filter),
            'filter' => $filter,
            'filters' => ['' => 'Active', ListVendors::FLAGGED => 'Check this vendor', ListVendors::RETIRED => 'Retired'],
            'canCreate' => app(Permission::class)->allows($actor, 'vendors.edit'),
            'canExport' => app(Permission::class)->allows($actor, 'inventory.export'),
            'canExportQuestionnaires' => app(Permission::class)->allows($actor, 'inventory.export') && app(Permission::class)->allows($actor, 'questionnaires.view'),
        ]);
    }
}
