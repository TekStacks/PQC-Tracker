<x-layouts.guest title="Unsubscribe">
    <h1 class="text-xl font-semibold text-center text-gray-900 dark:text-gray-50 mb-4">Unsubscribe from the monthly digest?</h1>
    <p class="text-sm text-center mb-6">Alerts about the items and vendors assigned to you keep coming.</p>

    <form method="POST" action="{{ request()->fullUrl() }}">
        @csrf
        <button type="submit" class="flex w-full min-h-11 items-center justify-center rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Unsubscribe</button>
    </form>
</x-layouts.guest>
