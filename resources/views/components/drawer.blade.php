@props(['title', 'open' => 'open'])

{{--
    A drawer for forms and details. `open` names the Alpine property that shows it. Below sm it is a bottom sheet up to
    the full height; from sm a panel from the right. Focus stays inside while it is open and returns to the opener.
--}}
<template x-teleport="body">
    <div class="fixed inset-0 z-50" x-show="{{ $open }}" x-cloak x-trap.inert.noscroll="{{ $open }}" x-on:keydown.escape.window="{{ $open }} = false">
        <div class="absolute inset-0 bg-gray-900/30" x-show="{{ $open }}" x-transition.opacity x-on:click="{{ $open }} = false" aria-hidden="true"></div>

        <div
            role="dialog"
            aria-modal="true"
            aria-label="{{ $title }}"
            {{ $attributes->class(['absolute flex flex-col bg-white dark:bg-gray-800 shadow-lg inset-x-0 bottom-0 max-h-[100dvh] rounded-t-xl sm:inset-y-0 sm:left-auto sm:right-0 sm:w-full sm:max-w-md sm:max-h-none sm:rounded-none']) }}
            x-show="{{ $open }}"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="translate-y-full sm:translate-y-0 sm:translate-x-full"
            x-transition:enter-end="translate-y-0 sm:translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="translate-y-0 sm:translate-x-0"
            x-transition:leave-end="translate-y-full sm:translate-y-0 sm:translate-x-full"
        >
            <div class="flex items-center justify-between gap-4 px-4 sm:px-6 h-16 shrink-0 border-b border-gray-200 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-50 truncate">{{ $title }}</h2>
                <button type="button" class="inline-flex items-center justify-center min-h-11 min-w-11 -mr-2 rounded-md focus-visible:outline-2 focus-visible:outline-brand-500 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200" x-on:click="{{ $open }} = false">
                    <span class="sr-only">Close</span>
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12" /></svg>
                </button>
            </div>
            <div class="grow overflow-y-auto overscroll-contain px-4 sm:px-6 py-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))]">
                {{ $slot }}
            </div>
        </div>
    </div>
</template>
