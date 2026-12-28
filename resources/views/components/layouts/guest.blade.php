@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ filled($title) ? "{$title} | ".config('app.name') : config('app.name') }}</title>

        <x-favicon />
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <x-accent-style />

        <x-theme-script />
    </head>
    {{-- A single centered box on a plain background. --}}
    <body class="font-sans antialiased bg-gray-100 dark:bg-gray-900 text-gray-600 dark:text-gray-400 min-h-[100dvh] flex flex-col">
        <main class="grow flex items-center justify-center px-4 py-10">
            <div class="w-full max-w-sm bg-white dark:bg-gray-800 rounded-xl shadow-sm p-6 sm:p-8">
                <div class="flex flex-col items-center gap-3 mb-6">
                    <x-brand-logo shape="wide" mark-class="h-12 w-12 shrink-0" logo-class="h-12 w-auto max-w-64" alt="" />
                    <span class="text-lg font-bold text-gray-900 dark:text-gray-50">{{ config('app.name') }}</span>
                    @if (filled($organization = \App\Support\Organization::name()))
                        <span id="organization-name" class="-mt-2 text-sm text-gray-600 dark:text-gray-300">{{ $organization }}</span>
                    @endif
                </div>
                {{ $slot }}
            </div>
        </main>

        <x-footer class="pb-[max(1rem,env(safe-area-inset-bottom))]" />
    </body>
</html>
