@props(['name'])

{{-- A page's help, sliding down under its heading when the (i) is pressed. --}}
<div id="page-help" x-data="{ open: false }" x-on:toggle-help.window="open = ! open" x-show="open" x-collapse x-cloak>
    <div class="mb-6 max-w-3xl rounded-xl border border-brand-500/30 bg-brand-500/5 dark:bg-brand-500/10 px-4 py-4 sm:px-5">
        <x-help-prose>
            @include('help.'.$name)
            <p><a href="{{ route('about') }}">About this tracker</a></p>
        </x-help-prose>
    </div>
</div>
