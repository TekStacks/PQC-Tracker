@use(App\Support\Navigation)

{{-- Docked at lg and up; below lg a drawer from the left, opened by the tray's Menu. --}}
<div class="min-w-fit">
    <div
        class="fixed inset-0 z-40 bg-gray-900/30 lg:hidden transition-opacity duration-200"
        :class="sidebarOpen ? 'opacity-100' : 'opacity-0 pointer-events-none'"
        aria-hidden="true"
        x-cloak
    ></div>

    <div
        id="sidebar"
        class="flex flex-col absolute z-40 left-0 top-0 lg:static lg:translate-x-0 h-[100dvh] w-64 shrink-0 overflow-y-auto no-scrollbar bg-white dark:bg-gray-800 p-4 pt-[max(1rem,env(safe-area-inset-top))] transition-transform duration-200 ease-in-out max-lg:-translate-x-64 max-lg:invisible lg:rounded-r-2xl shadow-sm"
        :class="{ 'max-lg:-translate-x-64 max-lg:invisible': ! sidebarOpen }"
        x-on:click.outside="sidebarOpen = false"
        x-on:keydown.escape.window="sidebarOpen = false"
    >
        <div class="flex items-center gap-3 mb-8 px-2">
            <button type="button" class="lg:hidden inline-flex items-center justify-center min-h-11 min-w-11 -ml-2 text-gray-500 hover:text-gray-600 dark:text-gray-400 dark:hover:text-gray-300" x-on:click.stop="sidebarOpen = false" aria-controls="sidebar" :aria-expanded="sidebarOpen">
                <span class="sr-only">Close menu</span>
                <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M10.7 18.7l1.4-1.4L7.8 13H20v-2H7.8l4.3-4.3-1.4-1.4L4 12z" />
                </svg>
            </button>
            <a class="flex items-center min-w-0" href="{{ route('home') }}">
                <x-brand-logo shape="wide" mark-class="h-8 w-8 shrink-0" logo-class="h-8 w-auto max-w-48">
                    <span class="text-base font-bold text-gray-900 dark:text-gray-50">{{ config('app.name') }}</span>
                </x-brand-logo>
            </a>
        </div>

        <x-app.sidebar-group heading="Sections" :items="Navigation::sections(auth()->user())" />

        @if ($admin = Navigation::admin(auth()->user()))
            <x-app.sidebar-group heading="Admin" :items="$admin" class="mt-8" />
        @endif

        <a href="{{ route('about') }}" @if (request()->routeIs('about')) aria-current="page" @endif class="mt-8 inline-flex items-center min-h-11 px-3 text-sm font-medium text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-gray-50 focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md">About this tracker</a>
    </div>
</div>
