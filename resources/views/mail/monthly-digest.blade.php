<x-mail::message>
# Digest for {{ $month }}

## What changed

@forelse ($changes as $change)
**[{{ $change['label'] }}]({{ $change['url'] }})**

@foreach ($change['lines'] as $line)
- {{ $line }}
@endforeach

@empty
Nothing changed on your items and vendors.

@endforelse
## Coming up

@forelse ($comingUp as $soon)
- [{{ $soon['label'] }}]({{ $soon['url'] }}): {{ $soon['line'] }}
@empty
Nothing is coming up.
@endforelse
@if ($unsubscribeUrl)

[Unsubscribe]({{ $unsubscribeUrl }}) from this monthly digest. Alerts about the items and vendors assigned to you keep coming.
@endif
</x-mail::message>
