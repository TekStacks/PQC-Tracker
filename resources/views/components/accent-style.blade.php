{{-- The saved accent color's shades over the stock blue. html:root outranks the stylesheet's :root wherever Vite puts it. --}}
@if ($shades = \App\Support\Accent::shades())
<style id="accent-color">html:root{@foreach ($shades as $shade => $hex)--color-brand-{{ $shade }}:{{ $hex }};@endforeach}</style>
@endif
