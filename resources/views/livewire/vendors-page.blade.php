<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-5xl mx-auto">
    <div class="sm:flex sm:items-center sm:justify-between gap-4 mb-6">
        <div class="flex min-w-0 items-center gap-1 mb-4 sm:mb-0">
            <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-gray-50 min-w-0">Vendors</h1>
            <x-help-button />
        </div>

        <div class="flex flex-wrap gap-2">
            @if ($canExport)
                <a href="{{ route('vendors.export') }}" class="inline-flex items-center min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Export CSV</a>
            @endif
            @if ($canExportQuestionnaires)
                <a href="{{ route('questionnaires.export') }}" class="inline-flex items-center min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Export questionnaires</a>
            @endif
            @if ($canCreate)
                <a href="{{ route('vendors.create') }}" class="inline-flex items-center min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">New vendor</a>
            @endif
        </div>
    </div>

    <x-help-panel name="vendors" />

    <nav aria-label="Filter vendors" class="mb-4 flex flex-wrap gap-2">
        @foreach ($filters as $value => $label)
            <a href="{{ route('vendors', $value === '' ? [] : ['show' => $value]) }}" wire:click.prevent="$set('show', '{{ $value }}')"
                @if (($filter ?? '') === $value) aria-current="page" @endif
                @class([
                    'inline-flex items-center min-h-11 rounded-full px-4 text-sm font-medium focus-visible:outline-2 focus-visible:outline-brand-500',
                    'bg-brand-600 text-white' => ($filter ?? '') === $value,
                    'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700' => ($filter ?? '') !== $value,
                ])>{{ $label }}</a>
        @endforeach
    </nav>

    <p id="vendors-count" role="status" class="mb-3 text-sm text-gray-600 dark:text-gray-300">{{ $vendors->isEmpty() ? 'No vendors' : $vendors->count().' '.Str::plural('vendor', $vendors->count()) }}</p>

    @if ($vendors->isEmpty())
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm">
            <x-empty-state title="No vendors here" :message="match ($filter) {
                'check' => 'No vendor needs checking.',
                'retired' => 'No vendor is retired.',
                default => $canCreate ? 'Add the first one with New vendor.' : 'Vendors appear here once an Editor adds them.',
            }">
                <x-slot:icon>
                    <x-app.nav-icon name="vendors" class="w-7 h-7" />
                </x-slot:icon>
            </x-empty-state>
        </div>
    @else
        <ul id="vendors-cards" class="sm:hidden space-y-3">
            @foreach ($vendors as $vendor)
                <li wire:key="vendor-card-{{ $vendor->id }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 py-3 text-sm">
                    <a href="{{ route('vendors.show', $vendor->id) }}" class="inline-flex items-center min-h-11 font-medium text-gray-900 dark:text-gray-100 hover:text-brand-600 dark:hover:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md break-words">{{ $vendor->name }}</a>
                    @if ($vendor->needs_check)
                        <x-vendor-check-badge />
                    @endif
                    <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-2 text-gray-600 dark:text-gray-300">
                        <dt>Role:</dt>
                        <dd>{{ $vendor->role?->label() }}</dd>
                        <dt>Active items:</dt>
                        <dd class="tabular-nums">{{ $vendor->active_items_count }}</dd>
                    </dl>
                </li>
            @endforeach
        </ul>

        <div class="hidden sm:block bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-x-auto">
            <table class="table-auto w-full text-sm">
                <thead class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-900/40 border-b border-gray-200 dark:border-gray-700">
                    <tr>
                        <th scope="col" class="px-3 py-3 text-left">Name</th>
                        <th scope="col" class="px-3 py-3 text-left">Role</th>
                        <th scope="col" class="px-3 py-3 text-right">Active items</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach ($vendors as $vendor)
                        <tr wire:key="vendor-{{ $vendor->id }}" class="relative hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            <td class="px-3 py-3 font-medium text-gray-900 dark:text-gray-100 [overflow-wrap:anywhere]">
                                {{-- The link covers the whole row, so any cell opens the vendor. --}}
                                <a href="{{ route('vendors.show', $vendor->id) }}" class="inline-flex items-center min-h-11 hover:text-brand-600 dark:hover:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md after:absolute after:inset-0">{{ $vendor->name }}</a>
                                @if ($vendor->needs_check)
                                    <x-vendor-check-badge />
                                @endif
                            </td>
                            <td class="px-3 py-3">{{ $vendor->role?->label() }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ $vendor->active_items_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
