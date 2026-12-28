<x-layouts.app title="About this tracker">
    <div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-3xl mx-auto">
        <h1 class="mb-6 text-2xl md:text-3xl font-bold text-gray-900 dark:text-gray-50">About this tracker</h1>
        <div class="rounded-xl bg-white dark:bg-gray-800 shadow-sm p-5 sm:p-6">
            <x-help-prose>
                @include('help.about')
            </x-help-prose>
        </div>
    </div>
</x-layouts.app>
