@use(App\Models\Vendor)

@php
    $button = 'w-full sm:w-auto min-h-11 rounded-lg px-4 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500';
    $secondary = $button.' bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 text-gray-800 dark:text-gray-100 hover:bg-gray-50 dark:hover:bg-gray-700';
@endphp

<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-5xl mx-auto"
    x-on:focus-element.window="$nextTick(() => document.querySelector($event.detail.selector)?.focus())">
    <a href="{{ route('vendors') }}" class="inline-flex items-center min-h-11 text-sm font-medium text-brand-600 dark:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md">Vendors</a>
    <div class="mb-6 flex flex-wrap items-center gap-2">
        <div class="flex min-w-0 items-center gap-1">
            <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-gray-50 break-words min-w-0">{{ $vendor->name }}</h1>
            <x-help-button />
        </div>
        @if ($vendor->needs_check)
            <x-vendor-check-badge class="ml-0" />
        @endif
    </div>

    <x-help-panel name="vendor" />

    @if ($refusal)
        <p id="vendor-refusal" tabindex="-1" role="alert" class="mb-4 rounded-lg bg-red-500/10 px-3 py-2 text-sm text-red-600 dark:text-red-400 focus:outline-2 focus:outline-red-500">{{ $refusal }}</p>
    @endif
    <div id="vendor-notice" tabindex="-1" role="status" class="focus:outline-2 focus:outline-brand-500 rounded-lg">
        @if ($notice)
            <p class="mb-4 rounded-lg bg-brand-50 dark:bg-brand-900/40 px-3 py-2 text-sm text-brand-800 dark:text-brand-100">{{ $notice }}</p>
        @endif
    </div>
    @if ($vendor->retired_at !== null)
        <p class="mb-4 rounded-lg bg-gray-100 dark:bg-gray-900/60 px-3 py-2 text-sm text-gray-700 dark:text-gray-200">This vendor is retired.</p>
    @endif

    <section aria-labelledby="section-details" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 sm:px-6 py-5">
        <h2 id="section-details" class="text-lg font-semibold text-gray-900 dark:text-gray-50 mb-4">Details</h2>

        @if ($canEdit)
            <form wire:submit="save" class="space-y-6" novalidate>
                @include('livewire.vendors.fields')

                <div class="flex flex-col sm:flex-row-reverse sm:items-center gap-3">
                    <button type="submit" class="{{ $button }} bg-brand-600 hover:bg-brand-700 text-white">Save changes</button>
                    <div id="vendor-status" role="status" class="text-sm text-brand-800 dark:text-brand-100">
                        @if ($status)
                            <p class="rounded-lg bg-brand-50 dark:bg-brand-900/40 px-3 py-2">{{ $status }}</p>
                        @endif
                    </div>
                </div>
            </form>
        @else
            <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-2 text-sm">
                @foreach (Vendor::FIELDS as $field => $label)
                    @continue($field === 'name')
                    <div @class(['sm:col-span-2' => $field === 'notes'])>
                        <dt class="font-medium text-gray-700 dark:text-gray-200">{{ $label }}</dt>
                        <dd class="mt-0.5 break-words whitespace-pre-line text-gray-900 dark:text-gray-100">{{ match ($field) {
                            'role' => $vendor->role?->label(),
                            'contract_renews_on' => $vendor->contract_renews_on?->format('M j, Y'),
                            default => $vendor->{$field},
                        } }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif
    </section>

    @if ($canEdit)
        <section aria-labelledby="section-manage" class="mt-6 bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 sm:px-6 py-5">
            <h2 id="section-manage" class="text-lg font-semibold text-gray-900 dark:text-gray-50 mb-4">Retire or merge</h2>

            @if ($vendor->retired_at === null)
                <div class="space-y-6">
                    <div>
                        <p class="text-sm mb-3">A vendor with no active items can be retired. It leaves the vendors list and the vendor picker, and can be restored.</p>
                        <x-confirm-button action="retire" :message="'Retire '.$vendor->name.'?'" confirm="Retire" class="{{ $secondary }}">Retire vendor</x-confirm-button>
                    </div>

                    <form wire:submit="merge" novalidate>
                        <label for="vendor-merge-into" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Merge into</label>
                        <p id="vendor-merge-help" class="text-sm mb-2">Moves every item and questionnaire round of {{ $vendor->name }} to the vendor chosen and retires {{ $vendor->name }}.</p>
                        <div class="flex flex-col sm:flex-row gap-3">
                            <select id="vendor-merge-into" wire:model="mergeInto" aria-describedby="vendor-merge-help @error('mergeInto') vendor-merge-into-error @enderror"
                                @error('mergeInto') aria-invalid="true" @enderror
                                class="block w-full sm:max-w-sm min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40">
                                <option value="">Choose a vendor</option>
                                @foreach ($mergeTargets as $targetId => $name)
                                    <option value="{{ $targetId }}">{{ $name }}</option>
                                @endforeach
                            </select>
                            <x-confirm-button action="merge" :message="'Merge '.$vendor->name.' into the vendor chosen? This moves its items and questionnaire rounds and retires it.'" confirm="Merge" class="{{ $secondary }}">Merge</x-confirm-button>
                        </div>
                        @error('mergeInto')
                            <p id="vendor-merge-into-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </form>
                </div>
            @else
                <button type="button" wire:click="restore" class="{{ $secondary }}">Restore vendor</button>
            @endif
        </section>
    @endif

    @if ($canSeeQuestionnaires)
        <livewire:vendor-questionnaires :vendor-id="$vendor->id" :key="'vendor-questionnaires-'.$vendor->id" />
    @endif

    @if ($canSeeStakeholders)
        <livewire:stakeholder-assignments kind="vendor" :subject-id="$vendor->id" :key="'vendor-stakeholders-'.$vendor->id" />
    @endif

    <section aria-labelledby="section-items" class="mt-6 bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 sm:px-6 py-5">
        <h2 id="section-items" class="text-lg font-semibold text-gray-900 dark:text-gray-50 mb-4">Items</h2>

        @if ($vendor->items->isEmpty())
            <p class="text-sm">No active items.</p>
        @else
            <ul class="divide-y divide-gray-100 dark:divide-gray-700/60 text-sm">
                @foreach ($vendor->items as $item)
                    <li wire:key="vendor-item-{{ $item->id }}" class="py-2 sm:flex sm:items-center sm:gap-4">
                        <a href="{{ route('items.show', $item->id) }}" class="inline-flex items-center min-h-11 font-medium text-gray-900 dark:text-gray-100 hover:text-brand-600 dark:hover:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md [overflow-wrap:anywhere] sm:flex-1">{{ $item->label() }}</a>
                        <span class="block sm:w-56 [overflow-wrap:anywhere] text-gray-600 dark:text-gray-300">{{ $item->hostPort() }}</span>
                        <span class="block sm:w-24 text-gray-600 dark:text-gray-300">{{ $item->priority->label() }}</span>
                        <span class="block sm:w-40 text-gray-600 dark:text-gray-300">{{ $item->remediation_status->label() }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
