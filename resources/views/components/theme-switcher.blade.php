@use(App\Enums\Theme)

@php($current = auth()->user()?->theme ?? Theme::Device)

{{-- Light, Dark and Device, with the saved choice pressed. Choosing one applies it at once and saves it to the user. --}}
<div
    {{ $attributes->class(['relative shrink-0']) }}
    data-theme-switcher
    @auth data-save-url="{{ route('appearance.update') }}" @endauth
    x-data="themeSwitcher(@js($current->value))"
    x-on:keydown.escape="if (open) { open = false; $refs.trigger.focus() }"
    x-on:click.outside="open = false"
    x-on:focusout="if (! $root.contains($event.relatedTarget)) open = false"
>
    <button
        type="button"
        class="inline-flex items-center justify-center min-h-11 min-w-11 rounded-full text-gray-500 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500"
        x-ref="trigger"
        aria-label="Theme: {{ $current->label() }}"
        x-bind:aria-label="'Theme: ' + label"
        aria-controls="theme-switcher-panel"
        aria-expanded="false"
        x-bind:aria-expanded="open.toString()"
        x-on:click="open = ! open"
    >
        @foreach (Theme::cases() as $theme)
            <x-theme-icon :theme="$theme" @class(['w-5 h-5', 'hidden' => $theme !== $current]) x-bind:class="{ hidden: theme !== '{{ $theme->value }}' }" />
        @endforeach
    </button>

    <div
        id="theme-switcher-panel"
        class="hidden absolute top-full right-0 z-50 mt-1 min-w-36 p-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg"
        x-bind:class="{ hidden: ! open }"
    >
        @foreach (Theme::cases() as $theme)
            <button
                type="button"
                @class([
                    'flex w-full items-center gap-3 min-h-11 px-3 rounded-md text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700/50',
                    'text-brand-600 dark:text-brand-400' => $theme === $current,
                    'text-gray-600 dark:text-gray-300' => $theme !== $current,
                ])
                x-bind:class="{ 'text-brand-600 dark:text-brand-400': theme === '{{ $theme->value }}', 'text-gray-600 dark:text-gray-300': theme !== '{{ $theme->value }}' }"
                data-theme-option="{{ $theme->value }}"
                aria-pressed="{{ $theme === $current ? 'true' : 'false' }}"
                x-bind:aria-pressed="(theme === '{{ $theme->value }}').toString()"
                x-on:click="choose('{{ $theme->value }}')"
            >
                <x-theme-icon :theme="$theme" class="w-5 h-5 shrink-0" />
                <span>{{ $theme->label() }}</span>
            </button>
        @endforeach
    </div>
</div>
