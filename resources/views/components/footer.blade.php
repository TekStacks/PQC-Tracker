{{-- The page footer: the app's name linked to its site, and for a signed in user the version linked to its release. --}}
@php($release = auth()->check() ? app(App\Support\AppVersion::class) : null)

<footer {{ $attributes->class('px-4 py-4 text-center text-xs text-gray-500 dark:text-gray-400') }}>
    <a href="https://pqc-tracker.com" class="font-medium hover:text-gray-700 dark:hover:text-gray-200 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 rounded-sm">PQC Tracker</a>
    @if ($release?->version)
        <a href="{{ $release->releaseUrl() }}" target="_blank" rel="noopener noreferrer" class="ml-1 hover:text-gray-700 dark:hover:text-gray-200 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 rounded-sm">v{{ $release->version }}</a>
    @endif
</footer>
