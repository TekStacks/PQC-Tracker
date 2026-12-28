{{-- Both regions are always in the page, so a screen reader announces the text when it arrives. --}}
<div id="{{ $control }}-refusal" role="alert">
    @if ($refusal && $messageFor === $control)
        <p class="mt-2 rounded-lg bg-red-500/10 px-3 py-2 text-sm text-red-600 dark:text-red-400">{{ $refusal }}</p>
    @endif
</div>
<div id="{{ $control }}-status" role="status">
    @if ($status && $messageFor === $control)
        <p class="mt-2 rounded-lg bg-brand-50 dark:bg-brand-900/40 px-3 py-2 text-sm text-brand-800 dark:text-brand-100">{{ $status }}</p>
    @endif
</div>
