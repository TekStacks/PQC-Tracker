@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
@if ($logo = \App\Support\Logo::fit('square_light', 200, 40))
<img data-logo="mail" src="{{ $logo['url'] }}" alt="" width="{{ $logo['width'] }}" height="{{ $logo['height'] }}" style="display: inline-block; width: {{ $logo['width'] }}px; height: {{ $logo['height'] }}px; border: 0; vertical-align: middle; margin-right: 10px;">
@else
<img src="{{ asset('images/brand/logo-email.png') }}" alt="" width="40" height="40" style="display: inline-block; width: 40px; height: 40px; border: 0; vertical-align: middle; margin-right: 10px;">
@endif
<span style="vertical-align: middle;">{{ $slot }}</span>
</a>
</td>
</tr>
