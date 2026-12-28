@props(['title' => null])

@use(App\Enums\Theme)

@php($saved = auth()->user()?->theme)

<!DOCTYPE html>
{{-- A saved Light or Dark theme is in the HTML the server sends; Device and no choice are settled by the theme script. --}}
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    @if ($saved) data-theme="{{ $saved->value }}" @endif
    @if ($saved === Theme::Dark) class="dark" style="color-scheme: dark" @elseif ($saved === Theme::Light) style="color-scheme: light" @endif
>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ filled($title) ? "{$title} | ".config('app.name') : config('app.name') }}</title>

        <x-favicon />
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <x-accent-style />
        @livewireStyles

        <x-theme-script />
    </head>
    <body class="font-sans antialiased bg-gray-100 dark:bg-gray-900 text-gray-600 dark:text-gray-400" x-data="{ sidebarOpen: false }">
        <div class="flex h-[100dvh] overflow-hidden pl-[env(safe-area-inset-left)] pr-[env(safe-area-inset-right)]">
            <x-app.sidebar />

            <div class="relative flex flex-col flex-1 min-w-0 overflow-y-auto overflow-x-hidden">
                <x-app.header />

                <main class="grow">
                    <x-update-notice />
                    {{ $slot }}
                </main>

                {{-- Below lg, room for the tab bar (3.5rem), the bottom safe area under it and the footer's own 1rem. --}}
                <x-footer class="max-lg:pb-[calc(4.5rem+env(safe-area-inset-bottom))]" />
            </div>
        </div>

        <x-app.tab-bar />

        @livewireScripts
    </body>
</html>
