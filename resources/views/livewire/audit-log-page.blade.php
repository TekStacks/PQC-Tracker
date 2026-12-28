<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-7xl mx-auto">
    <div class="sm:flex sm:items-center sm:justify-between gap-4 mb-8">
        <div class="flex min-w-0 items-center gap-1 mb-4 sm:mb-0">
            <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-gray-50 min-w-0">Audit log</h1>
            <x-help-button />
        </div>

        @if ($exportUrl)
            <a href="{{ $exportUrl }}" class="inline-flex items-center min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Export CSV</a>
        @endif
    </div>

    <x-help-panel name="audit-log" />

    @php
        $field = 'block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40';
    @endphp

    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4 mb-6 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div>
                <label for="audit-user" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">User</label>
                <select id="audit-user" wire:model.live="user" class="{{ $field }}">
                    <option value="">All users</option>
                    @foreach ($choices['users'] as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="audit-item" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Item</label>
                <select id="audit-item" wire:model.live="item" class="{{ $field }}">
                    <option value="">All items</option>
                    @foreach ($choices['items'] as $id => $label)
                        <option value="{{ $id }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="audit-action" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Action</label>
                <select id="audit-action" wire:model.live="action" class="{{ $field }}">
                    <option value="">All actions</option>
                    @foreach ($choices['actions'] as $event)
                        <option value="{{ $event }}">{{ $event }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="audit-from" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">From</label>
                <input id="audit-from" type="date" wire:model.live="from" class="{{ $field }}">
            </div>
            <div>
                <label for="audit-to" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">To</label>
                <input id="audit-to" type="date" wire:model.live="to" class="{{ $field }}">
            </div>
        </div>

        @if ($filtered)
            <button type="button" wire:click="clearFilters" class="inline-flex items-center min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Clear filters</button>
        @endif
    </div>

    <p id="audit-status" role="status" class="sr-only">{{ $entries->isEmpty() ? 'No audit entries.' : $entries->total().' '.Str::plural('entry', $entries->total()) }}</p>

    @if ($entries->isEmpty())
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm">
            <x-empty-state title="No audit entries" :message="$filtered ? 'No audit entries match these filters.' : 'No audit entries yet.'">
                <x-slot:icon>
                    <x-app.nav-icon name="audit-log" class="w-7 h-7" />
                </x-slot:icon>
            </x-empty-state>
        </div>
    @else
        @php
            $who = fn ($entry) => $entry->causer_name ?? $entry->api_token_name ?? $entry->process_name;
            $aboutItem = fn ($entry) => $entry->subject instanceof \App\Models\Item ? $entry->subject : null;
        @endphp

        <ul id="audit-cards" class="sm:hidden space-y-3">
            @foreach ($entries as $entry)
                <li wire:key="audit-card-{{ $entry->id }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 py-3 text-sm break-words">
                    <p class="font-medium text-gray-900 dark:text-gray-100">{{ $entry->sentence }}</p>
                    <p class="text-gray-600 dark:text-gray-300">
                        {{ $who($entry) }}
                        <time datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->format('M j, Y g:i A') }}</time>
                    </p>
                    <p class="text-gray-600 dark:text-gray-300">{{ $entry->event }}</p>
                    @if ($aboutItem($entry))
                        <a href="{{ route('items.show', $aboutItem($entry)->id) }}" class="inline-flex items-center min-h-11 text-brand-600 dark:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md">{{ $aboutItem($entry)->label() }}</a>
                    @endif
                </li>
            @endforeach
        </ul>

        <div class="hidden sm:block bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-x-auto">
            <table class="table-auto w-full text-sm">
                <thead class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-900/40 border-b border-gray-200 dark:border-gray-700">
                    <tr>
                        <th scope="col" class="px-3 py-3 text-left">When</th>
                        <th scope="col" class="px-3 py-3 text-left">User</th>
                        <th scope="col" class="px-3 py-3 text-left">Action</th>
                        <th scope="col" class="px-3 py-3 text-left">Item</th>
                        <th scope="col" class="px-3 py-3 text-left">Summary</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach ($entries as $entry)
                        <tr wire:key="audit-{{ $entry->id }}">
                            <td class="px-3 py-3 whitespace-nowrap"><time datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->format('M j, Y g:i A') }}</time></td>
                            <td class="px-3 py-3 [overflow-wrap:anywhere]">{{ $who($entry) }}</td>
                            <td class="px-3 py-3 whitespace-nowrap">{{ $entry->event }}</td>
                            <td class="px-3 py-3 [overflow-wrap:anywhere]">
                                @if ($aboutItem($entry))
                                    <a href="{{ route('items.show', $aboutItem($entry)->id) }}" class="inline-flex items-center min-h-11 text-brand-600 dark:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md">{{ $aboutItem($entry)->label() }}</a>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-gray-900 dark:text-gray-100 [overflow-wrap:anywhere]">{{ $entry->sentence }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $entries->links() }}</div>
    @endif
</div>
