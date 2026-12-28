<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-7xl mx-auto">
    <div class="flex min-w-0 items-center gap-1 mb-2">
        <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-gray-50 min-w-0">Published view</h1>
        <x-help-button />
    </div>

    <livewire:welcome />
    <x-help-panel name="published" />
    <p class="mb-6 text-sm text-gray-600 dark:text-gray-300">Read only. The items an Admin has published, with the fields an Admin has chosen to show.</p>

    @php($field = 'block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40')

    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-4 mb-6 grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="sm:col-span-3">
            <label for="published-search" class="sr-only">Search the published items</label>
            <input id="published-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Search published items" autocomplete="off" class="{{ $field }}">
        </div>
        <div class="grid grid-cols-2 gap-3 sm:hidden">
            <div>
                <label for="published-sort" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Sort by</label>
                <select id="published-sort" wire:model.live="sort" class="{{ $field }}">
                    <option value="">Default</option>
                    @foreach ($columns as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="published-direction" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Direction</label>
                <select id="published-direction" wire:model.live="direction" class="{{ $field }}">
                    <option value="">Ascending</option>
                    <option value="desc">Descending</option>
                </select>
            </div>
        </div>
    </div>

    <p id="published-status" role="status" class="sr-only">{{ $items->isEmpty() && $search !== '' ? 'No published items match this search.' : ($items->count() === 1 ? '1 item' : $items->count().' items') }}</p>

    @if ($items->isEmpty() && $search !== '')
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 py-10 text-center text-sm text-gray-600 dark:text-gray-300">No published items match this search.</div>
    @elseif ($items->isEmpty())
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm">
            <x-empty-state title="Nothing published yet" message="Items appear here once an Admin publishes them.">
                <x-slot:icon>
                    <x-app.nav-icon name="published" class="w-7 h-7" />
                </x-slot:icon>
            </x-empty-state>
        </div>
    @else
        <ul id="published-cards" class="sm:hidden space-y-3">
            @foreach ($items as $item)
                <li wire:key="published-card-{{ $item->id }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 py-3 text-sm">
                    <a href="{{ route('published.show', $item->id) }}" class="inline-flex items-center min-h-11 font-medium text-gray-900 dark:text-gray-100 hover:text-brand-600 dark:hover:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md break-words">{{ $item->label }}</a>
                    <dl class="mt-2 grid grid-cols-2 gap-x-3 gap-y-1 text-gray-600 dark:text-gray-300">
                        @foreach ($columns as $key => $label)
                            @continue($key === 'system_name')
                            <dt>{{ $label }}:</dt>
                            <dd class="[overflow-wrap:anywhere]">{{ $item->values[$key] }}</dd>
                        @endforeach
                    </dl>
                </li>
            @endforeach
        </ul>

        <div class="hidden sm:block bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-x-auto">
            <table class="table-auto w-full text-sm">
                <thead class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-900/40 border-b border-gray-200 dark:border-gray-700">
                    <tr>
                        @unless (isset($columns['system_name']))
                            <th scope="col" class="px-3 py-3 text-left">Item</th>
                        @endunless
                        @foreach ($columns as $key => $label)
                            <th scope="col" @if ($sorted === $key) aria-sort="{{ $descending ? 'descending' : 'ascending' }}" @endif class="px-3 py-3 text-left">
                                <button type="button" wire:click="sortBy('{{ $key }}')" class="inline-flex items-center gap-1 min-h-11 uppercase text-left hover:text-gray-900 dark:hover:text-gray-100 focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md">{{ $label }}@if ($sorted === $key)<svg class="w-3 h-3 fill-current @if ($descending) rotate-180 @endif" viewBox="0 0 12 12" aria-hidden="true"><path d="M6 3l4 5H2z" /></svg>@endif</button>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach ($items as $item)
                        <tr wire:key="published-{{ $item->id }}" class="relative hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            @unless (isset($columns['system_name']))
                                <td class="px-3 py-3 font-medium text-gray-900 dark:text-gray-100">
                                    <a href="{{ route('published.show', $item->id) }}" class="inline-flex items-center min-h-11 hover:text-brand-600 dark:hover:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md after:absolute after:inset-0">{{ $item->label }}</a>
                                </td>
                            @endunless
                            @foreach ($columns as $key => $label)
                                @if ($key === 'system_name')
                                    <td class="px-3 py-3 font-medium text-gray-900 dark:text-gray-100 [overflow-wrap:anywhere]">
                                        {{-- The link covers the whole row, so any cell opens the item. --}}
                                        <a href="{{ route('published.show', $item->id) }}" class="inline-flex items-center min-h-11 hover:text-brand-600 dark:hover:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md after:absolute after:inset-0">{{ $item->label }}</a>
                                    </td>
                                @else
                                    <td class="px-3 py-3 [overflow-wrap:anywhere]">{{ $item->values[$key] }}</td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
