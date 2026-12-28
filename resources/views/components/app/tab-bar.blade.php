@use(App\Support\Navigation)

{{-- The phone tab bar, below lg only. Its height (min-h-14, 3.5rem) matches the bottom padding on the layout's main. --}}
<nav id="tab-bar" aria-label="Sections" class="lg:hidden fixed inset-x-0 bottom-0 z-30 bg-white dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700 pb-[env(safe-area-inset-bottom)] pl-[env(safe-area-inset-left)] pr-[env(safe-area-inset-right)]">
    <ul class="flex">
        @foreach (Navigation::tray(auth()->user()) as $item)
            @php($active = Navigation::isActive($item))
            <li class="flex-1 min-w-0">
                <a
                    @class([
                        'flex flex-col items-center justify-center min-h-14 gap-0.5 px-1 transition',
                        'text-brand-600 dark:text-brand-400' => $active,
                        'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200' => ! $active,
                    ])
                    href="{{ route($item['route']) }}"
                    @if ($active) aria-current="page" @endif
                >
                    <x-app.nav-icon :name="$item['key']" class="w-6 h-6 shrink-0" />
                    <span class="text-xs font-medium truncate max-w-full">{{ $item['short'] ?? $item['label'] }}</span>
                </a>
            </li>
        @endforeach
        <li class="flex-1 min-w-0">
            <button type="button" class="flex flex-col items-center justify-center w-full min-h-14 gap-0.5 px-1 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200" x-on:click.stop="sidebarOpen = true" aria-controls="sidebar" :aria-expanded="sidebarOpen">
                <x-app.nav-icon name="menu" class="w-6 h-6 shrink-0" />
                <span class="text-xs font-medium">Menu</span>
            </button>
        </li>
    </ul>
</nav>
