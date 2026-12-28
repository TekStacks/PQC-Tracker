<x-mail::message>
# Alerts for {{ $day->format('F j, Y') }}
@php($byType = collect($lines)->groupBy('type'))
@if ($byType->has('certificate_expiry'))

## Certificates expired or expiring

@foreach ($byType['certificate_expiry'] as $line)
- [{{ $line['label'] }}]({{ $line['url'] }}):@if ($line['days'] < 0) expired on {{ $line['due_on']->format('F j, Y') }}, {{ abs($line['days']) }} {{ Str::plural('day', abs($line['days'])) }} ago.@elseif ($line['days'] === 0) expires today, {{ $line['due_on']->format('F j, Y') }}.@else expires on {{ $line['due_on']->format('F j, Y') }}, in {{ $line['days'] }} {{ Str::plural('day', $line['days']) }}.@endif

@endforeach
@endif
@if ($byType->has('target_date'))

## Target dates

@foreach ($byType['target_date'] as $line)
- [{{ $line['label'] }}]({{ $line['url'] }}):@if ($line['days'] < 0) target date missed on {{ $line['due_on']->format('F j, Y') }}, {{ abs($line['days']) }} {{ Str::plural('day', abs($line['days'])) }} ago.@elseif ($line['days'] === 0) target date is today, {{ $line['due_on']->format('F j, Y') }}.@else target date is {{ $line['due_on']->format('F j, Y') }}, in {{ $line['days'] }} {{ Str::plural('day', $line['days']) }}.@endif

@endforeach
@endif
@if ($byType->has('questionnaire_due'))

## Questionnaires due

@foreach ($byType['questionnaire_due'] as $line)
- [{{ $line['label'] }}]({{ $line['url'] }}):@if ($line['days'] < 0) overdue since {{ $line['due_on']->format('F j, Y') }}, {{ abs($line['days']) }} {{ Str::plural('day', abs($line['days'])) }} ago.@elseif ($line['days'] === 0) due today, {{ $line['due_on']->format('F j, Y') }}.@else due on {{ $line['due_on']->format('F j, Y') }}, in {{ $line['days'] }} {{ Str::plural('day', $line['days']) }}.@endif

@endforeach
@endif
@if ($byType->has('questionnaire_follow_up'))

## Questionnaire follow-ups

@foreach ($byType['questionnaire_follow_up'] as $line)
- [{{ $line['label'] }}]({{ $line['url'] }}): follow up today, {{ $line['due_on']->format('F j, Y') }}.

@endforeach
@endif
@if ($byType->has('review_queue_age'))

## Findings waiting for review

@foreach ($byType['review_queue_age'] as $line)
- [{{ $line['label'] }}]({{ $line['url'] }}): waiting since {{ $line['due_on']->format('F j, Y') }}, {{ abs($line['days']) }} {{ Str::plural('day', abs($line['days'])) }}.

@endforeach
@endif
</x-mail::message>
