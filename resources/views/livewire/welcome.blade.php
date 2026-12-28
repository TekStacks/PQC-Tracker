{{-- Points a new person to the overview. --}}
<div>
    @if (auth()->user()->show_welcome)
        <div id="welcome"
            class="mb-6 flex flex-col gap-3 rounded-xl border border-brand-500/30 bg-brand-500/5 dark:bg-brand-500/10 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <p class="text-sm text-gray-800 dark:text-gray-100"><strong>New here?</strong> See what this tracker is for, how it works and what you can do.</p>
            <div class="flex gap-2 shrink-0">
                <a href="{{ route('about') }}" class="inline-flex items-center justify-center min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">About this tracker</a>
                <button type="button" wire:click="close" class="min-h-11 rounded-lg px-3 text-sm font-medium text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-gray-50 focus-visible:outline-2 focus-visible:outline-brand-500">Close</button>
            </div>
        </div>
    @endif
</div>
