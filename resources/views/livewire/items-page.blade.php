<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-7xl mx-auto"
    x-on:focus-element.window="$nextTick(() => document.querySelector($event.detail.selector)?.focus())">
    <div class="sm:flex sm:items-center sm:justify-between gap-4 mb-8">
        <div class="flex min-w-0 items-center gap-1 mb-4 sm:mb-0">
            <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-gray-50 min-w-0">Items</h1>
            <x-help-button />
        </div>

        <div class="flex flex-wrap gap-2">
            @if ($canImport)
                <a href="{{ route('items.import') }}" class="inline-flex items-center min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Import</a>
            @endif
            @if ($exportUrl)
                <a href="{{ $exportUrl }}" class="inline-flex items-center min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Export CSV</a>
            @endif
            @if ($canEdit)
                <a href="{{ route('items.create') }}" class="inline-flex items-center min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">New item</a>
            @endif
        </div>
    </div>

    <x-help-panel name="items" />

    @if ($notice)
        <p role="status" class="mb-4 rounded-lg bg-brand-50 dark:bg-brand-900/40 px-3 py-2 text-sm text-brand-800 dark:text-brand-100">{{ $notice }}</p>
    @endif

    @php
        $field = 'block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40';
        $checkbox = 'w-5 h-5 rounded border-gray-300 dark:border-gray-600 text-brand-600 focus:ring-brand-500';
        $sortable = ['system' => 'System', 'host' => 'Host:Port', 'vendor' => 'Vendor', 'priority' => 'Priority', 'status' => 'Remediation status', 'pq_hybrid' => 'PQ hybrid', 'key_type' => 'Cert key type', 'expiry' => 'Days to expiry', 'target_date' => 'Target date'];
    @endphp

    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4 mb-6 space-y-3" x-data="{ filtersOpen: false }">
        <div>
            <label for="items-search" class="sr-only">Search by system, host, cert subject or SANs</label>
            <input id="items-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Search items" autocomplete="off" class="{{ $field }}">
        </div>

        <div class="grid grid-cols-2 gap-3 sm:hidden">
            <div>
                <label for="items-sort" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Sort by</label>
                <select id="items-sort" wire:model.live="sort" class="{{ $field }}">
                    <option value="">System</option>
                    @foreach (array_slice($sortable, 1, null, true) as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="items-direction" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Direction</label>
                <select id="items-direction" wire:model.live="direction" class="{{ $field }}">
                    <option value="">Ascending</option>
                    <option value="desc">Descending</option>
                </select>
            </div>
        </div>

        {{-- On a phone the filters fold behind this toggle; from sm up they always show. --}}
        <button type="button" wire:ignore.self x-on:click="filtersOpen = ! filtersOpen" x-bind:aria-expanded="filtersOpen.toString()" aria-controls="items-filters" class="sm:hidden inline-flex items-center gap-2 min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Filters{{ $activeFilters ? " ({$activeFilters})" : '' }}<svg class="w-3 h-3 fill-current" x-bind:class="filtersOpen && 'rotate-180'" viewBox="0 0 12 12" aria-hidden="true"><path d="M6 9L2 4h8z" /></svg></button>

        <div id="items-filters" wire:ignore.self class="max-sm:hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3" x-bind:class="{ 'max-sm:hidden': ! filtersOpen }">
            <div>
                <label for="filter-vendor" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Vendor</label>
                <select id="filter-vendor" wire:model.live="vendor" class="{{ $field }}">
                    <option value="">All vendors</option>
                    @foreach ($vendors as $option)
                        <option value="{{ $option->id }}">{{ $option->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-priority" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Priority</label>
                <select id="filter-priority" wire:model.live="priority" class="{{ $field }}">
                    <option value="">Any priority</option>
                    @foreach (\App\Enums\Priority::cases() as $option)
                        <option value="{{ $option->value }}">{{ $option->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-status" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Remediation status</label>
                <select id="filter-status" wire:model.live="status" class="{{ $field }}">
                    <option value="">Any status</option>
                    @foreach (\App\Enums\RemediationStatus::cases() as $option)
                        <option value="{{ $option->value }}">{{ $option->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-key-type" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Cert key type</label>
                <select id="filter-key-type" wire:model.live="keyType" class="{{ $field }}">
                    <option value="">All key types</option>
                    @foreach ($keyTypes as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-pq" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">PQ hybrid</label>
                <select id="filter-pq" wire:model.live="pq" class="{{ $field }}">
                    <option value="">Either</option>
                    <option value="yes">Has PQ hybrid</option>
                    <option value="no">Lacks PQ hybrid</option>
                </select>
            </div>
            <div>
                <label for="filter-expiry" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Cert expiry</label>
                <select id="filter-expiry" wire:model.live="expiry" class="{{ $field }}">
                    <option value="">Any expiry</option>
                    <option value="expired">Expired</option>
                    <option value="30">Within 30 days</option>
                    <option value="60">Within 60 days</option>
                    <option value="90">Within 90 days</option>
                </select>
            </div>
            <div>
                <label for="filter-retired" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Retired</label>
                <select id="filter-retired" wire:model.live="retired" class="{{ $field }}">
                    <option value="">Hide retired</option>
                    <option value="with">Include retired</option>
                    <option value="only">Retired only</option>
                </select>
            </div>
            <div>
                <span class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1" aria-hidden="true">Target date</span>
                <div class="flex items-center gap-2 min-h-11">
                    <input id="filter-overdue" type="checkbox" @checked($filter->overdue) x-on:change="$wire.set('overdue', $el.checked ? 'yes' : '')" class="rounded border-gray-300 dark:border-gray-600 text-brand-600 focus:ring-brand-500">
                    <label for="filter-overdue" class="text-sm text-gray-700 dark:text-gray-200">Overdue only</label>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @if ($filtered)
                <button type="button" wire:click="clearFilters" class="inline-flex items-center min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Clear filters</button>
            @endif

            <details class="hidden sm:block relative">
                <summary class="inline-flex items-center min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Columns</summary>
                <fieldset class="absolute z-10 mt-2 w-72 max-h-96 overflow-y-auto rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-lg p-3">
                    <legend class="sr-only">More columns to show</legend>
                    @foreach ($columnOptions as $key => $label)
                        <label class="flex items-center gap-2 min-h-11 text-sm text-gray-700 dark:text-gray-200">
                            <input type="checkbox" wire:model.live="columns" value="{{ $key }}" class="rounded border-gray-300 dark:border-gray-600 text-brand-600 focus:ring-brand-500">
                            {{ $label }}
                        </label>
                    @endforeach
                </fieldset>
            </details>
        </div>
    </div>

    @if ($canEdit)
        <div id="items-bulk-result" role="status" tabindex="-1" class="focus:outline-none">
            @if ($bulkResult)
                <p class="mb-4 rounded-lg bg-brand-50 dark:bg-brand-900/40 px-3 py-2 text-sm text-brand-800 dark:text-brand-100">{{ $bulkResult }}</p>
            @endif
        </div>
    @endif

    @if ($canEdit && $selectedCount > 0)
        <form id="items-bulk" wire:submit="applyBulk" novalidate aria-labelledby="items-bulk-heading" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4 mb-6 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="items-bulk-heading" class="text-base font-semibold text-gray-900 dark:text-gray-50">{{ $selectedCount }} selected</h2>
                <button type="button" wire:click="clearSelection" class="inline-flex items-center min-h-11 rounded-lg px-3 text-sm font-medium text-brand-600 dark:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500">Clear selection</button>
            </div>

            @error('bulk')
                <p id="bulk-error" role="alert" class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label for="bulk-priority" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Priority</label>
                    <select id="bulk-priority" wire:model="bulkPriority" @error('bulkPriority') aria-invalid="true" aria-describedby="bulk-priority-error" @enderror class="{{ $field }}">
                        <option value="">Leave as is</option>
                        @foreach (\App\Enums\Priority::cases() as $option)
                            <option value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </select>
                    @error('bulkPriority')<p id="bulk-priority-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="bulk-status" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Remediation status</label>
                    <select id="bulk-status" wire:model.live="bulkStatus" @error('bulkStatus') aria-invalid="true" aria-describedby="bulk-status-error" @enderror class="{{ $field }}">
                        <option value="">Leave as is</option>
                        @foreach (\App\Enums\RemediationStatus::cases() as $option)
                            <option value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </select>
                    @error('bulkStatus')<p id="bulk-status-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="bulk-target-date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Target date</label>
                    <input id="bulk-target-date" type="date" wire:model="bulkTargetDate" @error('bulkTargetDate') aria-invalid="true" aria-describedby="bulk-target-date-error" @enderror class="{{ $field }}">
                    @error('bulkTargetDate')<p id="bulk-target-date-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                </div>
                @if ($bulkStatus === \App\Enums\RemediationStatus::RiskAccepted->value)
                    <div class="sm:col-span-3">
                        <label for="bulk-notes" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Remediation notes, written on every selected item</label>
                        <textarea id="bulk-notes" wire:model="bulkNotes" rows="3" @error('bulkNotes') aria-invalid="true" aria-describedby="bulk-notes-error" @enderror class="{{ $field }} py-2"></textarea>
                        @error('bulkNotes')<p id="bulk-notes-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                    </div>
                @endif
            </div>

            <div class="flex flex-col sm:flex-row gap-3">
                <button type="submit" class="w-full sm:w-auto min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Apply to selected</button>
                <x-confirm-button action="retireSelected" message="Retire the selected items? They leave the list and free their hosts and ports. You can restore each one from its page." confirm="Retire" class="w-full sm:w-auto min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Retire selected</x-confirm-button>
                @if ($canPublish)
                    <button type="button" wire:click="publishSelected(true)" class="w-full sm:w-auto min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Publish selected</button>
                    <button type="button" wire:click="publishSelected(false)" class="w-full sm:w-auto min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Unpublish selected</button>
                @endif
            </div>

            @if ($stakeholders === [])
                <p class="border-t border-gray-200 dark:border-gray-700 pt-3 text-sm text-gray-700 dark:text-gray-300">There are no active stakeholders. <a href="{{ route('stakeholders') }}" class="inline-flex items-center min-h-11 font-medium text-brand-600 dark:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md">Add a stakeholder</a></p>
            @elseif ($stakeholders !== null)
                <div class="flex flex-col sm:flex-row sm:items-start gap-3 border-t border-gray-200 dark:border-gray-700 pt-3">
                    <div class="sm:w-72">
                        <label for="bulk-stakeholder" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Stakeholder</label>
                        <select id="bulk-stakeholder" wire:model="bulkStakeholder" @error('bulkStakeholder') aria-invalid="true" aria-describedby="bulk-stakeholder-error" @enderror class="{{ $field }}">
                            <option value="">Choose a stakeholder</option>
                            @foreach ($stakeholders as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        @error('bulkStakeholder')<p id="bulk-stakeholder-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                    </div>
                    <button type="button" wire:click="assignSelected(true)" class="w-full sm:w-auto sm:mt-6 min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Assign to selected</button>
                    <button type="button" wire:click="assignSelected(false)" class="w-full sm:w-auto sm:mt-6 min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Remove from selected</button>
                </div>
            @endif
        </form>
    @endif

    <p id="items-status" role="status" class="sr-only">{{ $items->isEmpty() && $filtered ? 'No items match these filters.' : ($items->count() === 1 ? '1 item' : $items->count().' items') }}</p>

    @if ($items->isEmpty() && $filtered)
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 py-10 text-center text-sm text-gray-600 dark:text-gray-300">No items match these filters.</div>
    @elseif ($items->isEmpty())
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm">
            <x-empty-state title="No items yet" :message="$canEdit ? 'Add the first one with New item.' : 'Items appear here once an Editor adds them.'">
                <x-slot:icon>
                    <x-app.nav-icon name="items" class="w-7 h-7" />
                </x-slot:icon>
            </x-empty-state>
        </div>
    @else
        <ul id="items-cards" class="sm:hidden space-y-3">
            @foreach ($items as $item)
                <li wire:key="item-card-{{ $item->id }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 py-3 text-sm">
                    <div class="flex items-center gap-3">
                        @if ($canEdit)
                            <label class="inline-flex items-center justify-center min-w-11 min-h-11 -ml-3">
                                <input type="checkbox" wire:model.live="selected" value="{{ $item->id }}" aria-label="Select {{ $item->label() }}" class="{{ $checkbox }}">
                            </label>
                        @endif
                        <a href="{{ route('items.show', $item->id) }}" class="inline-flex items-center min-h-11 font-medium text-gray-900 dark:text-gray-100 hover:text-brand-600 dark:hover:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md">{{ $item->label() }}</a>
                    </div>
                    <p class="break-all text-gray-600 dark:text-gray-300">{{ $item->hostPort() }}</p>
                    <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-2 text-gray-600 dark:text-gray-300">
                        <dt>Priority:</dt>
                        <dd>{{ $item->priority->label() }}</dd>
                        <dt>Remediation status:</dt>
                        <dd>{{ $item->remediation_status->label() }}</dd>
                        <dt>Days to expiry:</dt>
                        <dd @class(['tabular-nums', 'text-red-600 dark:text-red-400 font-medium' => ($item->daysToExpiry() ?? 0) < 0])>{{ $item->daysToExpiry() }}</dd>
                    </dl>
                </li>
            @endforeach
        </ul>

        {{-- Long values wrap anywhere, so the table needs less width than its longest host or PQ hybrid text. --}}
        <div class="hidden sm:block bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-x-auto">
            <table class="table-auto w-full text-sm">
                <thead class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-900/40 border-b border-gray-200 dark:border-gray-700">
                    <tr>
                        @if ($canEdit)
                            <th scope="col" class="w-px pl-3 py-3">
                                <label class="inline-flex items-center justify-center min-w-11 min-h-11">
                                    <input type="checkbox" wire:click="toggleAll" @checked($selectedCount > 0 && $selectedCount >= $items->count()) aria-label="Select all listed items" class="{{ $checkbox }}">
                                </label>
                            </th>
                        @endif
                        @foreach ($sortable as $key => $label)
                            @php
                                $active = ($filter->sort ?? 'system') === $key;
                            @endphp
                            <th scope="col" @if ($active) aria-sort="{{ $filter->descending ? 'descending' : 'ascending' }}" @endif @class(['px-3 py-3', 'text-right' => $key === 'expiry', 'text-left' => $key !== 'expiry'])>
                                <button type="button" wire:click="sortBy('{{ $key }}')" class="inline-flex items-center gap-1 min-h-11 uppercase hover:text-gray-900 dark:hover:text-gray-100 focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md">{{ $label }}@if ($active)<svg class="w-3 h-3 fill-current @if ($filter->descending) rotate-180 @endif" viewBox="0 0 12 12" aria-hidden="true"><path d="M6 3l4 5H2z" /></svg>@endif</button>
                            </th>
                        @endforeach
                        @foreach ($extraColumns as $label)
                            <th scope="col" class="px-3 py-3 text-left">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach ($items as $item)
                        <tr wire:key="item-{{ $item->id }}" class="relative hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            @if ($canEdit)
                                {{-- Raised above the row's link, which covers the rest of the row. --}}
                                <td class="relative z-10 w-px pl-3 py-3">
                                    <label class="inline-flex items-center justify-center min-w-11 min-h-11">
                                        <input type="checkbox" wire:model.live="selected" value="{{ $item->id }}" aria-label="Select {{ $item->label() }}" class="{{ $checkbox }}">
                                    </label>
                                </td>
                            @endif
                            <td class="px-3 py-3 font-medium text-gray-900 dark:text-gray-100 [overflow-wrap:anywhere]">
                                {{-- The link covers the whole row, so any cell opens the item. --}}
                                <a href="{{ route('items.show', $item->id) }}" class="inline-flex items-center min-h-11 hover:text-brand-600 dark:hover:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md after:absolute after:inset-0">{{ $item->label() }}</a>
                            </td>
                            <td class="px-3 py-3 [overflow-wrap:anywhere]">{{ $item->hostPort() }}</td>
                            <td class="px-3 py-3 [overflow-wrap:anywhere]">{{ $item->vendor?->name }}</td>
                            <td class="px-3 py-3">{{ $item->priority->label() }}</td>
                            <td class="px-3 py-3">{{ $item->remediation_status->label() }}</td>
                            <td class="px-3 py-3 [overflow-wrap:anywhere]">{{ $item->pq_hybrid }}</td>
                            <td class="px-3 py-3">{{ $item->cert_key_type }}</td>
                            <td @class(['px-3 py-3 text-right tabular-nums whitespace-nowrap', 'text-red-600 dark:text-red-400 font-medium' => ($item->daysToExpiry() ?? 0) < 0])>{{ $item->daysToExpiry() }}</td>
                            <td class="px-3 py-3 whitespace-nowrap">{{ $item->target_date?->format('M j, Y') }}</td>
                            @foreach ($extraColumns as $key => $label)
                                <td class="px-3 py-3 [overflow-wrap:anywhere]">{{ $display($item, $key) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
