<?php

namespace App\Livewire;

use App\Livewire\Concerns\WorksOnItems;
use App\Queries\Audit\AuditFilter;
use App\Queries\Audit\AuditLogChoices;
use App\Queries\Audit\ListAuditEntries;
use App\Support\Abilities\Permission;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The Audit log page: every audit entry, newest first and fifty at a time, filtered by user, item, action and date
 * range, as a table and as cards on a phone. The filters live in the URL, and the export holds the filtered entries.
 */
class AuditLogPage extends Component
{
    use WithPagination, WorksOnItems;

    private const int PER_PAGE = 50;

    #[Url]
    public string $user = '';

    #[Url]
    public string $item = '';

    #[Url]
    public string $action = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public function mount(): void
    {
        $this->actor();
    }

    /**
     * Goes back to the first page whenever a filter changes.
     */
    public function updated(string $property): void
    {
        if (in_array($property, ['user', 'item', 'action', 'from', 'to'], true)) {
            $this->resetPage();
        }
    }

    /**
     * Drops every filter.
     */
    public function clearFilters(): void
    {
        $this->reset('user', 'item', 'action', 'from', 'to');
        $this->resetPage();
    }

    public function render(): View
    {
        $actor = $this->actor();
        $filter = AuditFilter::fromArray(['user' => $this->user, 'item' => $this->item, 'action' => $this->action, 'from' => $this->from, 'to' => $this->to]);

        return view('livewire.audit-log-page', [
            'entries' => app(ListAuditEntries::class)->page($actor, $filter, self::PER_PAGE),
            'choices' => app(AuditLogChoices::class)->handle($actor),
            'filtered' => $filter->toArray() !== [],
            'exportUrl' => app(Permission::class)->allows($actor, 'inventory.export') ? route('audit-log.export', $filter->toArray()) : null,
        ]);
    }
}
