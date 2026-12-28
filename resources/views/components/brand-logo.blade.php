@props(['shape', 'markClass' => '', 'logoClass' => '', 'alt' => null])

@use(App\Support\Logo)
@use(App\Support\Organization)

@php($urls = ['light' => Logo::url("{$shape}_light"), 'dark' => Logo::url("{$shape}_dark")])

{{--
    The wide or square logo for the light theme and the dark, each the uploaded logo or the stock mark with the caller's
    content beside it. With no logo for either theme the stock mark shows once.
--}}
@if (array_filter($urls) === [])
    <span class="flex items-center gap-2.5 min-w-0">
        <x-brand-mark data-logo="stock" class="{{ $markClass }}" />
        {{ $slot }}
    </span>
@else
    @foreach (['light' => 'flex dark:hidden', 'dark' => 'hidden dark:flex'] as $theme => $shownIn)
        <span class="{{ $shownIn }} items-center gap-2.5 min-w-0">
            @if ($urls[$theme])
                <img data-logo="{{ $shape }}_{{ $theme }}" src="{{ $urls[$theme] }}" alt="{{ $alt ?? Organization::name() ?? config('app.name') }}" class="{{ $logoClass }} min-w-0 object-contain" />
            @else
                <x-brand-mark data-logo="stock" class="{{ $markClass }}" />
                {{ $slot }}
            @endif
        </span>
    @endforeach
@endif
