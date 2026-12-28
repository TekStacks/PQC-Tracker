<?php

namespace App\Livewire;

use App\Actions\Inventory\BulkPublishItems;
use App\Actions\Inventory\BulkRetireItems;
use App\Actions\Inventory\BulkUpdateItems;
use App\Actions\Stakeholders\BulkAssignStakeholder;
use App\Exceptions\ActionRefused;
use App\Livewire\Concerns\WorksOnItems;
use App\Models\Item;
use App\Queries\Inventory\ItemFilter;
use App\Queries\Inventory\ListActiveVendors;
use App\Queries\Inventory\ListCertKeyTypes;
use App\Queries\Inventory\ListItems;
use App\Queries\Stakeholders\FindStakeholder;
use App\Queries\Stakeholders\ListStakeholders;
use App\Support\Abilities\Permission;
use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The items list: the items the filters, search and sort ask for, with the default columns and any others switched
 * on, as a table, and as cards on a phone. The filters, search, sort and columns live in the URL. Each item opens
 * its page. An Editor selects items and sets priority, remediation status or target date on them, assigns or removes a
 * stakeholder on them, or retires them. An Admin also publishes or unpublishes them.
 */
class ItemsPage extends Component
{
    use WorksOnItems;

    /** The columns every list shows, as fields. */
    private const array DEFAULT_FIELDS = ['system_name', 'host', 'port', 'vendor_id', 'priority', 'remediation_status', 'pq_hybrid', 'cert_key_type', 'target_date'];

    #[Url]
    public string $search = '';

    #[Url]
    public string $vendor = '';

    #[Url]
    public string $priority = '';

    #[Url]
    public string $status = '';

    #[Url(as: 'key_type')]
    public string $keyType = '';

    #[Url]
    public string $pq = '';

    #[Url]
    public string $expiry = '';

    #[Url]
    public string $retired = '';

    #[Url]
    public string $overdue = '';

    #[Url]
    public string $sort = '';

    #[Url]
    public string $direction = '';

    /** @var list<string> the extra columns switched on, as fields */
    #[Url]
    public array $columns = [];

    /** @var list<string> the selected items' ids */
    public array $selected = [];

    public string $bulkPriority = '';

    public string $bulkStatus = '';

    public string $bulkTargetDate = '';

    public string $bulkNotes = '';

    /** The stakeholder to assign or remove, by id. */
    public string $bulkStakeholder = '';

    /** What the last bulk action did. */
    public ?string $bulkResult = null;

    /** The properties that change which items are listed. */
    private const array FILTERS = ['search', 'vendor', 'priority', 'status', 'keyType', 'pq', 'expiry', 'retired', 'overdue'];

    /** The bulk fields by the action's field names. */
    private const array BULK_FIELDS = [
        'priority' => 'bulkPriority', 'remediation_status' => 'bulkStatus', 'target_date' => 'bulkTargetDate',
        'remediation_notes' => 'bulkNotes', 'changes' => 'bulk',
    ];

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
        if (! in_array($column, ItemFilter::SORTS, true)) {
            return;
        }

        $this->direction = ($this->sort ?: 'system') === $column && $this->direction !== 'desc' ? 'desc' : '';
        $this->sort = $column;
    }

    /**
     * Drops every filter and the search, keeping the sort and the columns, and moves focus to the search.
     */
    public function clearFilters(): void
    {
        $this->reset(...self::FILTERS);
        $this->resetSelection();
        $this->focus('#items-search');
    }

    /**
     * Clears the selection when the search or a filter changes, so a bulk action only reaches items still listed.
     */
    public function updated(string $property): void
    {
        if (in_array($property, self::FILTERS, true)) {
            $this->resetSelection();
        }
    }

    /**
     * Selects every listed item, or clears the selection when they are all selected already.
     */
    public function toggleAll(): void
    {
        $listed = app(ListItems::class)->handle($this->actor(), $this->filter())->map(fn (Item $item): string => (string) $item->id)->all();

        $this->selected = array_diff($listed, $this->selected) === [] ? [] : $listed;
    }

    /**
     * Sets the chosen priority, remediation status and target date on the selected items. A field error shows under
     * its input.
     */
    public function applyBulk(): void
    {
        $this->bulkResult = null;

        try {
            $count = app(BulkUpdateItems::class)->handle($this->actor(), $this->selected, [
                'priority' => $this->bulkPriority, 'remediation_status' => $this->bulkStatus,
                'target_date' => $this->bulkTargetDate, 'remediation_notes' => $this->bulkNotes,
            ]);
        } catch (ValidationException $e) {
            $this->focus('[aria-invalid="true"]');

            throw ValidationException::withMessages(collect($e->errors())
                ->mapWithKeys(fn (array $messages, string $field): array => [self::BULK_FIELDS[$field] ?? $field => $messages])->all());
        }

        $this->finishBulk($count === 1 ? 'Updated 1 item.' : "Updated {$count} items.");
    }

    /**
     * Assigns the chosen stakeholder to the selected items, or removes them. A refusal shows under the stakeholder.
     */
    public function assignSelected(bool $assign): void
    {
        $this->bulkResult = null;
        $this->resetErrorBag();

        try {
            if (! ctype_digit($this->bulkStakeholder)) {
                throw new ActionRefused('Choose a stakeholder.');
            }

            $stakeholder = app(FindStakeholder::class)->handle($this->actor(), (int) $this->bulkStakeholder);
            $count = app(BulkAssignStakeholder::class)->handle($this->actor(), $this->selected, $stakeholder, $assign);
        } catch (ActionRefused $e) {
            $this->focus('[aria-invalid="true"]');

            throw ValidationException::withMessages(['bulkStakeholder' => $e->getMessage()]);
        }

        $items = $count === 1 ? '1 item' : "{$count} items";
        $this->finishBulk($assign ? "Assigned {$stakeholder->name} to {$items}." : "Removed {$stakeholder->name} from {$items}.");
    }

    /**
     * Retires the selected items.
     */
    public function retireSelected(): void
    {
        $count = app(BulkRetireItems::class)->handle($this->actor(), $this->selected);

        $this->finishBulk($count === 1 ? 'Retired 1 item.' : "Retired {$count} items.");
    }

    /**
     * Publishes or unpublishes the selected items.
     */
    public function publishSelected(bool $published): void
    {
        $count = app(BulkPublishItems::class)->handle($this->actor(), $this->selected, $published);
        $verb = $published ? 'Published' : 'Unpublished';

        $this->finishBulk($count === 1 ? "{$verb} 1 item." : "{$verb} {$count} items.");
    }

    /**
     * Clears the selection and the bulk fields, and moves focus to the search.
     */
    public function clearSelection(): void
    {
        $this->resetSelection();
        $this->focus('#items-search');
    }

    private function resetSelection(): void
    {
        $this->reset('selected', 'bulkPriority', 'bulkStatus', 'bulkTargetDate', 'bulkNotes', 'bulkStakeholder');
        $this->resetErrorBag();
    }

    /**
     * Clears the selection and shows the result, moving focus to it since the bulk form is gone.
     */
    private function finishBulk(string $result): void
    {
        $this->resetSelection();
        $this->bulkResult = $result;
        $this->focus('#items-bulk-result');
    }

    private function filter(): ItemFilter
    {
        return ItemFilter::fromArray([
            'search' => $this->search, 'vendor' => $this->vendor, 'priority' => $this->priority, 'status' => $this->status,
            'key_type' => $this->keyType, 'pq' => $this->pq, 'expiry' => $this->expiry, 'retired' => $this->retired,
            'overdue' => $this->overdue, 'sort' => $this->sort, 'direction' => $this->direction,
        ]);
    }

    /**
     * The fields that can be switched on as columns, with their labels.
     *
     * @return array<string, string>
     */
    private function optionalColumns(): array
    {
        return array_diff_key(Item::FIELDS + ['first_seen_on' => 'First seen', 'published' => 'Published'], array_flip(self::DEFAULT_FIELDS));
    }

    /**
     * A field's value as the list shows it.
     */
    private function display(Item $item, string $field): string
    {
        $value = $item->getAttribute($field);

        return match (true) {
            $value instanceof CarbonInterface => $value->format('M j, Y'),
            $value instanceof BackedEnum => (string) $value->value,
            is_bool($value) => $value ? 'Yes' : 'No',
            default => (string) $value,
        };
    }

    public function render(): View
    {
        $actor = $this->actor();
        $filter = $this->filter();
        $permission = app(Permission::class);
        $columns = array_filter($this->columns, is_string(...));
        $canEdit = $permission->allows($actor, 'items.edit');

        return view('livewire.items-page', [
            'items' => app(ListItems::class)->handle($actor, $filter),
            'filtered' => $filter != ItemFilter::fromArray(['sort' => $this->sort, 'direction' => $this->direction]),
            'filter' => $filter,
            'activeFilters' => count(array_filter([$filter->vendor, $filter->priority, $filter->status, $filter->keyType, $filter->pqHybrid, $filter->expiry, $filter->retired, $filter->overdue ?: null], fn (mixed $value): bool => $value !== null)),
            'columnOptions' => $this->optionalColumns(),
            'extraColumns' => array_intersect_key($this->optionalColumns(), array_flip($columns)),
            'display' => $this->display(...),
            'vendors' => $permission->allows($actor, 'vendors.view') ? app(ListActiveVendors::class)->handle($actor) : collect(),
            'keyTypes' => app(ListCertKeyTypes::class)->handle($actor),
            'canEdit' => $canEdit,
            'canPublish' => $permission->allows($actor, 'items.publish'),
            'stakeholders' => $canEdit && $this->selected !== [] && $permission->allows($actor, 'stakeholders.edit') ? app(ListStakeholders::class)->handle($actor)->pluck('name', 'id')->all() : null,
            'selectedCount' => $canEdit ? count(array_unique(array_filter($this->selected, is_string(...)))) : 0,
            'canImport' => $permission->allows($actor, 'inventory.import'),
            'notice' => session('status'),
            'exportUrl' => $permission->allows($actor, 'inventory.export') ? route('items.export', $filter->toArray()) : null,
        ]);
    }
}
