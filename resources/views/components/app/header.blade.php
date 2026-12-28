<header class="sticky top-0 z-30 pt-[env(safe-area-inset-top)] before:absolute before:inset-0 before:-z-10 before:backdrop-blur-md max-lg:before:bg-white/90 dark:max-lg:before:bg-gray-800/90 lg:before:bg-gray-100/90 dark:lg:before:bg-gray-900/90 max-lg:shadow-sm">
    <div class="px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16 lg:border-b border-gray-200 dark:border-gray-700">
            <div class="flex items-center min-w-0">
                <a class="lg:hidden flex items-center gap-2.5 min-h-11" href="{{ route('dashboard') }}">
                    <x-brand-logo shape="square" mark-class="h-7 w-7 shrink-0" logo-class="h-7 w-auto max-w-24" alt="" />
                    <span class="text-base font-bold text-gray-900 dark:text-gray-50">{{ config('app.name') }}</span>
                </a>
            </div>

            <div class="flex items-center shrink-0 gap-1 sm:gap-3">
                <x-theme-switcher />

                @auth
                    <hr class="w-px h-6 bg-gray-200 dark:bg-gray-700 border-none" />
                    <livewire:my-account />
                @endauth
            </div>
        </div>
    </div>
</header>
