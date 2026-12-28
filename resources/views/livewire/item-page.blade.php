@use(App\Support\ItemValues)
@use(Illuminate\Support\Arr)

<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-5xl mx-auto"
    x-on:focus-element.window="$nextTick(() => document.querySelector($event.detail.selector)?.focus())">
    <a href="{{ route('items') }}" class="inline-flex items-center min-h-11 text-sm font-medium text-brand-600 dark:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md">Items</a>
    <div class="mb-6 sm:flex sm:items-start sm:justify-between gap-4">
        <div class="min-w-0">
            <div class="flex min-w-0 items-center gap-1">
                <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-gray-50 break-words min-w-0">{{ $item->label() }}</h1>
                <x-help-button />
            </div>
            @if ($item->system_name !== null && $item->host !== null)
                <p class="mt-1 text-sm">{{ $item->hostPort() }}</p>
            @endif
        </div>

        @if ($canEdit)
            @if ($item->retired_at === null)
                <x-confirm-button action="retire" message="Retire this item? It leaves the list and frees its host and port. You can restore it later." confirm="Retire" id="item-retire" wire:key="item-retire" class="mt-4 sm:mt-0 w-full sm:w-auto shrink-0 min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Retire item</x-confirm-button>
            @else
                <button type="button" id="item-restore" wire:key="item-restore" wire:click="restore" class="mt-4 sm:mt-0 w-full sm:w-auto shrink-0 min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Restore item</button>
            @endif
        @endif
    </div>

    <x-help-panel name="item" />

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <p id="item-published" role="status" class="text-sm text-gray-700 dark:text-gray-200">{{ match (true) { ! $item->published => 'Not published.', $item->published_at === null => 'Published.', default => 'Published on '.$item->published_at->format('M j, Y').'.' } }}</p>
        @if ($canPublish)
            <button type="button" id="item-publish" wire:key="item-publish" wire:click="setPublished({{ $item->published ? 'false' : 'true' }})" class="w-full sm:w-auto min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">{{ $item->published ? 'Unpublish' : 'Publish' }}</button>
        @endif
    </div>

    <div id="item-lifecycle" role="status">
        @if ($item->retired_at !== null)
            <p class="mb-4 rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-100 dark:bg-gray-700/60 px-3 py-2 text-sm text-gray-800 dark:text-gray-100">Retired on {{ $item->retired_at->format('M j, Y') }}.</p>
        @elseif ($restored)
            <p class="mb-4 rounded-lg bg-brand-50 dark:bg-brand-900/40 px-3 py-2 text-sm text-brand-800 dark:text-brand-100">{{ $restored }}</p>
        @endif
    </div>

    @if ($refusal)
        <p id="item-refusal" tabindex="-1" role="alert" class="mb-4 rounded-lg bg-red-500/10 px-3 py-2 text-sm text-red-600 dark:text-red-400 focus:outline-2 focus:outline-red-500">{{ $refusal }}</p>
    @endif
    @if ($notice)
        <p class="mb-4 rounded-lg bg-brand-50 dark:bg-brand-900/40 px-3 py-2 text-sm text-brand-800 dark:text-brand-100">{{ $notice }}</p>
    @endif

    @if ($canEdit)
        <form wire:submit="save" class="space-y-6" novalidate>
            @include('livewire.items.sections')

            <div class="flex flex-col sm:flex-row-reverse sm:items-center gap-3">
                <button type="submit" class="w-full sm:w-auto min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Save changes</button>
                <div id="item-status" role="status" class="text-sm text-brand-800 dark:text-brand-100">
                    @if ($status)
                        <p class="rounded-lg bg-brand-50 dark:bg-brand-900/40 px-3 py-2">{{ $status }}</p>
                    @endif
                </div>
            </div>
        </form>
    @else
        <div class="space-y-6">
            @include('livewire.items.sections')
        </div>
    @endif

    @if ($canSeeStakeholders)
        <livewire:stakeholder-assignments kind="item" :subject-id="$item->id" :key="'item-stakeholders-'.$item->id" />
    @endif

    <section aria-labelledby="section-history" class="mt-6 bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 sm:px-6 py-5">
        <h2 id="section-history" class="text-lg font-semibold text-gray-900 dark:text-gray-50 mb-4">History</h2>

        @if ($history->isEmpty())
            <p class="text-sm">No changes recorded yet.</p>
        @else
            <ol class="space-y-5">
                @foreach ($history as $entry)
                    @php($fields = array_keys(Arr::except(($entry->attributes ?? []) + ($entry->old ?? []), 'stakeholder_id')))
                    <li wire:key="history-{{ $entry->id }}" class="text-sm">
                        <p class="text-gray-900 dark:text-gray-100">
                            <span class="font-medium">{{ $entry->causer_name ?? $entry->process_name ?? 'System' }}</span>
                            <span class="text-gray-500 dark:text-gray-400">
                                <time datetime="{{ $entry->created_at->toIso8601String() }}">{{ $entry->created_at->format('M j, Y g:i A') }}</time>
                            </span>
                        </p>
                        <p>{{ match ($entry->event) { 'item.created' => 'Created the item', 'item.updated' => 'Changed', default => $entry->sentence } }}</p>
                        @if ($fields !== [])
                            @foreach ($fields as $field)
                                <dl class="sm:hidden mt-2 border-t border-gray-100 dark:border-gray-700/60 pt-2 break-words">
                                    <dt class="font-medium text-gray-700 dark:text-gray-200">{{ ItemValues::label($field) }}</dt>
                                    <dd>Before: {{ ItemValues::format($field, $entry->old[$field] ?? null) }}</dd>
                                    <dd class="text-gray-900 dark:text-gray-100">After: {{ ItemValues::format($field, $entry->attributes[$field] ?? null) }}</dd>
                                </dl>
                            @endforeach
                            <div class="hidden sm:block mt-2">
                                <table class="w-full table-fixed text-left">
                                    <thead class="text-xs uppercase text-gray-500 dark:text-gray-400">
                                        <tr>
                                            <th scope="col" class="w-1/4 py-1 pr-4 font-semibold">Field</th>
                                            <th scope="col" class="py-1 pr-4 font-semibold">Before</th>
                                            <th scope="col" class="py-1 font-semibold">After</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                                        @foreach ($fields as $field)
                                            <tr>
                                                <th scope="row" class="py-1 pr-4 font-medium text-gray-700 dark:text-gray-200">{{ ItemValues::label($field) }}</th>
                                                <td class="py-1 pr-4 [overflow-wrap:anywhere]">{{ ItemValues::format($field, $entry->old[$field] ?? null) }}</td>
                                                <td class="py-1 [overflow-wrap:anywhere] text-gray-900 dark:text-gray-100">{{ ItemValues::format($field, $entry->attributes[$field] ?? null) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </section>
</div>
