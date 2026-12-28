<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-5xl mx-auto"
    x-on:focus-element.window="$nextTick(() => document.querySelector($event.detail.selector)?.focus())">
    <a href="{{ route('stakeholders.show', $stakeholder->id) }}" class="inline-flex items-center min-h-11 text-sm font-medium text-brand-600 dark:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md [overflow-wrap:anywhere]">{{ $stakeholder->name }}</a>
    <div class="flex min-w-0 items-center gap-1 mb-6">
        <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-gray-50 min-w-0">Digest preview</h1>
        <x-help-button />
    </div>

    <x-help-panel name="digest-preview" />

    <div id="digest-notice" tabindex="-1" role="status" class="focus:outline-2 focus:outline-brand-500 rounded-lg">
        @if ($notice)
            <p class="mb-4 rounded-lg bg-brand-50 dark:bg-brand-900/40 px-3 py-2 text-sm text-brand-800 dark:text-brand-100 [overflow-wrap:anywhere]">{{ $notice }}</p>
        @endif
    </div>

    @if ($canTest)
        <button type="button" wire:click="sendTest" wire:loading.attr="disabled" class="mb-6 w-full sm:w-auto min-h-11 rounded-lg px-4 text-sm font-semibold bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 text-gray-800 dark:text-gray-100 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 disabled:opacity-60">Send a test to me</button>
    @endif

    @if ($unsent)
        <p class="mb-4 rounded-lg bg-gray-100 dark:bg-gray-900/60 px-3 py-2 text-sm text-gray-700 dark:text-gray-200 [overflow-wrap:anywhere]">{{ $unsent }}</p>
    @else
        <section aria-labelledby="section-email" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 sm:px-6 py-5">
            <h2 id="section-email" class="text-lg font-semibold text-gray-900 dark:text-gray-50">The email so far this month</h2>
            <p class="mt-1 mb-4 text-sm text-gray-700 dark:text-gray-200 break-words">Subject: {{ $subject }}</p>
            <iframe srcdoc="{{ $html }}" title="Digest email for {{ $stakeholder->name }}" sandbox="allow-popups allow-popups-to-escape-sandbox" class="block w-full h-[40rem] rounded-lg border border-gray-200 dark:border-gray-700 bg-white"></iframe>
        </section>
    @endif
</div>
