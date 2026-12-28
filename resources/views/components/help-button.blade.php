{{-- The (i) beside a page heading, which opens and closes the page's help. --}}
<button type="button" x-data="{ open: false }" x-on:click="$dispatch('toggle-help')" x-on:toggle-help.window="open = ! open"
    aria-controls="page-help" x-bind:aria-expanded="open" x-bind:class="open && 'text-brand-600 dark:text-brand-400'"
    {{ $attributes->class(['inline-flex shrink-0 items-center justify-center min-h-11 min-w-11 rounded-full text-gray-400 hover:text-brand-600 dark:text-gray-500 dark:hover:text-brand-400 focus-visible:outline-2 focus-visible:outline-brand-500']) }}>
    <span class="sr-only">What is this page?</span>
    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="M12 11v5M12 8h.01" /></svg>
</button>
