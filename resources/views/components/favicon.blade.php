@use(App\Support\Logo)

{{-- The browser tab icon: the square on light logo, or the stock mark. --}}
@if ($icon = Logo::url('square_light'))
    <link data-logo="favicon" rel="icon" href="{{ $icon }}" type="image/png">
@else
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
@endif
