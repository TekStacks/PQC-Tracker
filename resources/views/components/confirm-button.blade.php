@props(['action', 'message', 'params' => [], 'ask' => true, 'confirm' => 'Confirm'])

{{--
    A button that asks in the page before it calls a Livewire method: the question, Confirm and Cancel take its place.
    With `ask` false it calls at once. The method and its arguments are read when pressed, so they may change.
--}}
<span class="contents" x-data="{ asking: false }">
    <button type="button" {{ $attributes }} x-ref="trigger" x-show="! asking"
        data-action="{{ $action }}" data-params="{{ json_encode($params) }}" data-ask="{{ $ask ? '1' : '' }}"
        x-on:click="if ($el.dataset.ask) { asking = true; $nextTick(() => $refs.yes.focus({ preventScroll: true })) } else { $wire.call($el.dataset.action, ...JSON.parse($el.dataset.params)) }">{{ $slot }}</button>
    <span x-show="asking" x-cloak role="group" aria-label="Are you sure?" x-on:keydown.escape.stop="asking = false; $nextTick(() => $refs.trigger.focus({ preventScroll: true }))"
        class="flex basis-full flex-col gap-2 rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-left text-sm font-normal text-gray-800 dark:text-gray-100">
        <span class="whitespace-normal">{{ $message }}</span>
        <span class="flex flex-wrap gap-2">
            <button type="button" x-ref="yes" x-on:click="asking = false; $wire.call($refs.trigger.dataset.action, ...JSON.parse($refs.trigger.dataset.params))"
                class="min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">{{ $confirm }}</button>
            <button type="button" x-on:click="asking = false; $nextTick(() => $refs.trigger.focus({ preventScroll: true }))"
                class="min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-4 text-sm font-semibold text-gray-700 dark:text-gray-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Cancel</button>
        </span>
    </span>
</span>
