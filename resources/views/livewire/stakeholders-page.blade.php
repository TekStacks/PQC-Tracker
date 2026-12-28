<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-5xl mx-auto"
    x-on:focus-element.window="$nextTick(() => document.querySelector($event.detail.selector)?.focus())">
    <div class="flex min-w-0 items-center gap-1 mb-6">
        <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-gray-50 min-w-0">Stakeholders</h1>
        <x-help-button />
    </div>

    <x-help-panel name="stakeholders" />

    <nav aria-label="Filter stakeholders" class="mb-4 flex flex-wrap gap-2">
        @foreach ($filters as $value => $label)
            <a href="{{ route('stakeholders', $value === '' ? [] : ['show' => $value]) }}" wire:click.prevent="$set('show', '{{ $value }}')"
                @if ($filter === $value) aria-current="page" @endif
                @class([
                    'inline-flex items-center min-h-11 rounded-full px-4 text-sm font-medium focus-visible:outline-2 focus-visible:outline-brand-500',
                    'bg-brand-600 text-white' => $filter === $value,
                    'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700' => $filter !== $value,
                ])>{{ $label }}</a>
        @endforeach
    </nav>

    <p id="stakeholders-count" role="status" class="mb-3 text-sm text-gray-600 dark:text-gray-300">{{ $stakeholders->isEmpty() ? 'No stakeholders' : $stakeholders->count().' '.Str::plural('stakeholder', $stakeholders->count()) }}</p>

    @if ($stakeholders->isEmpty())
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm">
            <x-empty-state title="No stakeholders here" :message="match (true) {
                $filter !== '' => 'No stakeholder is deactivated.',
                $canEdit => 'Add the first one below.',
                default => 'Stakeholders appear here once an Editor adds them.',
            }">
                <x-slot:icon>
                    <x-app.nav-icon name="stakeholders" class="w-7 h-7" />
                </x-slot:icon>
            </x-empty-state>
        </div>
    @else
        <ul id="stakeholders-cards" class="sm:hidden space-y-3">
            @foreach ($stakeholders as $stakeholder)
                <li wire:key="stakeholder-card-{{ $stakeholder->id }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 py-3 text-sm">
                    <a href="{{ route('stakeholders.show', $stakeholder->id) }}" class="inline-flex items-center min-h-11 font-medium text-gray-900 dark:text-gray-100 hover:text-brand-600 dark:hover:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md break-words">{{ $stakeholder->name }}</a>
                    @if ($canEdit && $stakeholder->unsubscribedFromDigest())
                        <span class="block text-xs font-normal text-gray-500 dark:text-gray-400">Unsubscribed from the digest</span>
                    @endif
                    <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-2 text-gray-600 dark:text-gray-300">
                        <dt>Email:</dt>
                        <dd class="[overflow-wrap:anywhere]">{{ $stakeholder->email }}</dd>
                        <dt>Title:</dt>
                        <dd>{{ $stakeholder->title }}</dd>
                        <dt>Items:</dt>
                        <dd class="tabular-nums">{{ $stakeholder->items_count }}</dd>
                        <dt>Vendors:</dt>
                        <dd class="tabular-nums">{{ $stakeholder->vendors_count }}</dd>
                    </dl>
                </li>
            @endforeach
        </ul>

        <div class="hidden sm:block bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-x-auto">
            <table class="table-auto w-full text-sm">
                <thead class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-900/40 border-b border-gray-200 dark:border-gray-700">
                    <tr>
                        <th scope="col" class="px-3 py-3 text-left">Name</th>
                        <th scope="col" class="px-3 py-3 text-left">Email</th>
                        <th scope="col" class="px-3 py-3 text-left">Title</th>
                        <th scope="col" class="px-3 py-3 text-right">Items</th>
                        <th scope="col" class="px-3 py-3 text-right">Vendors</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach ($stakeholders as $stakeholder)
                        <tr wire:key="stakeholder-{{ $stakeholder->id }}" class="relative hover:bg-gray-50 dark:hover:bg-gray-700/40">
                            <td class="px-3 py-3 font-medium text-gray-900 dark:text-gray-100 [overflow-wrap:anywhere]">
                                {{-- The link covers the whole row, so any cell opens the stakeholder. --}}
                                <a href="{{ route('stakeholders.show', $stakeholder->id) }}" class="inline-flex items-center min-h-11 hover:text-brand-600 dark:hover:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md after:absolute after:inset-0">{{ $stakeholder->name }}</a>
                                @if ($canEdit && $stakeholder->unsubscribedFromDigest())
                                    <span class="block text-xs font-normal text-gray-500 dark:text-gray-400">Unsubscribed from the digest</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 [overflow-wrap:anywhere]">{{ $stakeholder->email }}</td>
                            <td class="px-3 py-3">{{ $stakeholder->title }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ $stakeholder->items_count }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ $stakeholder->vendors_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($canEdit)
        <section aria-labelledby="section-add" class="mt-6 bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 sm:px-6 py-5">
            <h2 id="section-add" class="text-lg font-semibold text-gray-900 dark:text-gray-50 mb-4">Add stakeholder</h2>

            <form wire:submit="create" class="space-y-6" novalidate>
                @include('livewire.stakeholders.fields')

                <div class="flex justify-end">
                    <button type="submit" class="w-full sm:w-auto min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Add stakeholder</button>
                </div>
            </form>
        </section>
    @endif
</div>
