@use(App\Models\Item)

@php
    $button = 'w-full sm:w-auto min-h-11 rounded-lg px-4 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500';
    $secondary = $button.' bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 text-gray-800 dark:text-gray-100 hover:bg-gray-50 dark:hover:bg-gray-700';
    $select = 'block w-full sm:max-w-sm min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40';
    $link = 'inline-flex items-center min-h-11 font-medium text-gray-900 dark:text-gray-100 hover:text-brand-600 dark:hover:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md [overflow-wrap:anywhere] sm:flex-1';
    $remove = 'min-h-11 rounded-lg px-3 text-sm font-medium text-red-600 dark:text-red-400 hover:bg-red-500/10 focus-visible:outline-2 focus-visible:outline-brand-500';
@endphp

<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-5xl mx-auto"
    x-on:focus-element.window="$nextTick(() => document.querySelector($event.detail.selector)?.focus())">
    <a href="{{ route('stakeholders') }}" class="inline-flex items-center min-h-11 text-sm font-medium text-brand-600 dark:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md">Stakeholders</a>
    <div class="flex min-w-0 items-center gap-1 mb-6">
        <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-gray-50 break-words min-w-0">{{ $stakeholder->name }}</h1>
        <x-help-button />
    </div>

    <x-help-panel name="stakeholder" />

    @if ($refusal && $section === null)
        <p id="stakeholder-refusal" tabindex="-1" role="alert" class="mb-4 rounded-lg bg-red-500/10 px-3 py-2 text-sm text-red-600 dark:text-red-400 focus:outline-2 focus:outline-red-500">{{ $refusal }}</p>
    @endif
    <div id="stakeholder-notice" tabindex="-1" role="status" class="focus:outline-2 focus:outline-brand-500 rounded-lg">
        @if ($notice && $section === null)
            <p class="mb-4 rounded-lg bg-brand-50 dark:bg-brand-900/40 px-3 py-2 text-sm text-brand-800 dark:text-brand-100">{{ $notice }}</p>
        @endif
    </div>
    @if ($stakeholder->deactivated_at !== null)
        <p class="mb-4 rounded-lg bg-gray-100 dark:bg-gray-900/60 px-3 py-2 text-sm text-gray-700 dark:text-gray-200">This stakeholder is deactivated.</p>
    @endif

    <section aria-labelledby="section-details" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 sm:px-6 py-5">
        <h2 id="section-details" class="text-lg font-semibold text-gray-900 dark:text-gray-50 mb-4">Details</h2>

        @if ($canEdit)
            <form wire:submit="save" class="space-y-6" novalidate>
                @include('livewire.stakeholders.fields')

                <div class="flex flex-col sm:flex-row-reverse sm:items-center gap-3">
                    <button type="submit" class="{{ $button }} bg-brand-600 hover:bg-brand-700 text-white">Save changes</button>
                    <div id="stakeholder-status" role="status" class="text-sm text-brand-800 dark:text-brand-100">
                        @if ($status)
                            <p class="rounded-lg bg-brand-50 dark:bg-brand-900/40 px-3 py-2">{{ $status }}</p>
                        @endif
                    </div>
                </div>
            </form>
        @else
            <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-2 text-sm">
                <div>
                    <dt class="font-medium text-gray-700 dark:text-gray-200">Email</dt>
                    <dd class="mt-0.5 [overflow-wrap:anywhere] text-gray-900 dark:text-gray-100">{{ $stakeholder->email }}</dd>
                </div>
                <div>
                    <dt class="font-medium text-gray-700 dark:text-gray-200">Title</dt>
                    <dd class="mt-0.5 break-words text-gray-900 dark:text-gray-100">{{ $stakeholder->title }}</dd>
                </div>
                <div>
                    <dt class="font-medium text-gray-700 dark:text-gray-200">Monthly digest</dt>
                    <dd class="mt-0.5 text-gray-900 dark:text-gray-100">{{ $stakeholder->digest_enabled ? 'On' : 'Off' }}</dd>
                </div>
            </dl>
        @endif
    </section>

    @if ($canEdit)
        <section aria-labelledby="section-digest" class="mt-6 bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 sm:px-6 py-5">
            <h2 id="section-digest" class="text-lg font-semibold text-gray-900 dark:text-gray-50 mb-4">Monthly digest</h2>
            @if ($stakeholder->unsubscribedFromDigest())
                <div class="mb-6">
                    <p class="text-sm mb-3">Unsubscribed from the digest on {{ $stakeholder->unsubscribed_at->format('M j, Y') }}.</p>
                    <button type="button" wire:click="resubscribe" class="{{ $secondary }}">Turn digest back on</button>
                </div>
            @endif
            <p class="text-sm mb-3">See what this stakeholder's digest says about the current month so far.</p>
            <a href="{{ route('stakeholders.digest', $stakeholder->id) }}" class="inline-flex items-center justify-center {{ $secondary }}">Preview digest</a>
        </section>
    @endif

    @foreach ([
        'items' => ['Items', $stakeholder->items, 'removeItem', 'items.show', 'assignToItem', 'assignItem', 'item', 'Assign to item', 'Choose an item', $itemOptions, 'No items assigned.', $noItemsLeft, 'items.create', 'Add an item'],
        'vendors' => ['Vendors', $stakeholder->vendors, 'removeVendor', 'vendors.show', 'assignToVendor', 'assignVendor', 'vendor', 'Assign to vendor', 'Choose a vendor', $vendorOptions, 'No vendors assigned.', $noVendorsLeft, 'vendors.create', 'Add a vendor'],
    ] as $key => [$heading, $assigned, $removeMethod, $showRoute, $assignMethod, $picker, $pickerId, $assignLabel, $placeholder, $options, $empty, $noneLeft, $addRoute, $addLabel])
        <section aria-labelledby="section-{{ $key }}" class="mt-6 bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 sm:px-6 py-5">
            <h2 id="section-{{ $key }}" class="text-lg font-semibold text-gray-900 dark:text-gray-50 mb-4">{{ $heading }}</h2>

            <div id="stakeholder-{{ $key }}-status" tabindex="-1" role="status" class="focus:outline-2 focus:outline-brand-500 rounded-lg">
                @if ($section === $key && $refusal)
                    <p class="mb-4 rounded-lg bg-red-500/10 px-3 py-2 text-sm text-red-600 dark:text-red-400">{{ $refusal }}</p>
                @elseif ($section === $key && $notice)
                    <p class="mb-4 rounded-lg bg-brand-50 dark:bg-brand-900/40 px-3 py-2 text-sm text-brand-800 dark:text-brand-100">{{ $notice }}</p>
                @endif
            </div>

            @if ($assigned->isEmpty())
                <p class="text-sm">{{ $empty }}</p>
            @else
                <ul class="divide-y divide-gray-100 dark:divide-gray-700/60 text-sm">
                    @foreach ($assigned as $record)
                        @php($name = $record instanceof Item ? $record->distinctLabel() : $record->name)
                        <li wire:key="stakeholder-{{ $pickerId }}-{{ $record->id }}" class="py-1 flex items-center gap-4">
                            <a href="{{ route($showRoute, $record->id) }}" class="{{ $link }}">{{ $name }}@if ($record->retired_at !== null) (retired)@endif</a>
                            @if ($canEdit)
                                <button type="button" wire:click="{{ $removeMethod }}({{ $record->id }})" aria-label="Remove {{ $name }}" class="{{ $remove }}">Remove</button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($canAssign && $options === [])
                <p class="mt-4 text-sm">{{ $noneLeft }} <a href="{{ route($addRoute) }}" class="inline-flex items-center min-h-11 font-medium text-brand-600 dark:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md">{{ $addLabel }}</a></p>
            @elseif ($canAssign)
                <form wire:submit="{{ $assignMethod }}" class="mt-4" novalidate>
                    <label for="stakeholder-{{ $pickerId }}" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">{{ $assignLabel }}</label>
                    <div class="flex flex-col sm:flex-row gap-3">
                        <select id="stakeholder-{{ $pickerId }}" wire:model="{{ $picker }}"
                            @error($picker) aria-invalid="true" aria-describedby="stakeholder-{{ $pickerId }}-error" @enderror class="{{ $select }}">
                            <option value="">{{ $placeholder }}</option>
                            @foreach ($options as $optionId => $optionName)
                                <option value="{{ $optionId }}">{{ $optionName }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="{{ $secondary }}">Assign</button>
                    </div>
                    @error($picker)
                        <p id="stakeholder-{{ $pickerId }}-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </form>
            @endif
        </section>
    @endforeach

    @if ($canEdit)
        <section aria-labelledby="section-manage" class="mt-6 bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 sm:px-6 py-5">
            <h2 id="section-manage" class="text-lg font-semibold text-gray-900 dark:text-gray-50 mb-4">Deactivate</h2>

            @if ($stakeholder->deactivated_at === null)
                <p class="text-sm mb-3">A deactivated stakeholder gets no mail and keeps their assignments. They can be restored.</p>
                <x-confirm-button action="deactivate" :message="'Deactivate '.$stakeholder->name.'?'" confirm="Deactivate" class="{{ $secondary }}">Deactivate stakeholder</x-confirm-button>
            @else
                <button type="button" wire:click="restore" class="{{ $secondary }}">Restore stakeholder</button>
            @endif
        </section>
    @endif
</div>
