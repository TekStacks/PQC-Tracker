<x-mail::message>
# The backup failed

The backup started at {{ $at->format('F j, Y g:i A T') }} did not finish:

{{ $reason }}
</x-mail::message>
