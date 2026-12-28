{{-- Laravel's mail theme, with the buttons and links in the saved accent color when there is one. --}}
@include('mail::themes.default')
@if ($color = \App\Support\Accent::shades()[600] ?? null)

a {
    color: {{ $color }};
}

.button-blue,
.button-primary {
    background-color: {{ $color }};
    border-bottom: 8px solid {{ $color }};
    border-left: 18px solid {{ $color }};
    border-right: 18px solid {{ $color }};
    border-top: 8px solid {{ $color }};
}
@endif
