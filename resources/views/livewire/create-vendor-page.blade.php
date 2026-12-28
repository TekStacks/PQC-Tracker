<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-3xl mx-auto"
    x-on:focus-element.window="$nextTick(() => document.querySelector($event.detail.selector)?.focus())">
    <a href="{{ route('vendors') }}" class="inline-flex items-center min-h-11 text-sm font-medium text-brand-600 dark:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md">Vendors</a>
    <div class="flex min-w-0 items-center gap-1 mb-6">
        <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-gray-50 min-w-0">New vendor</h1>
        <x-help-button />
    </div>

    <x-help-panel name="new-vendor" />

    <form wire:submit="save" class="space-y-6" novalidate>
        <section class="bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 sm:px-6 py-5">
            @include('livewire.vendors.fields')
        </section>

        <div class="flex justify-end">
            <button type="submit" class="w-full sm:w-auto min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Create vendor</button>
        </div>
    </form>
</div>
