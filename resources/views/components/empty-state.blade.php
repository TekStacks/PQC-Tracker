@props(['title', 'message'])

<div {{ $attributes->class(['flex flex-col items-center text-center px-4 py-16']) }}>
    <div class="flex items-center justify-center w-14 h-14 rounded-full bg-brand-500/[0.12] dark:bg-brand-500/[0.24] text-brand-600 dark:text-brand-400 mb-4">
        {{ $icon ?? '' }}
    </div>
    <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-50 mb-1">{{ $title }}</h2>
    <p class="text-sm max-w-sm">{{ $message }}</p>
</div>
