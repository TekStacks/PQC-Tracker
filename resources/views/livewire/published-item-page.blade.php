<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-3xl mx-auto">
    <a href="{{ route('published') }}" class="inline-flex items-center min-h-11 text-sm font-medium text-brand-600 dark:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md">Published view</a>
    <div class="flex min-w-0 items-center gap-1 mb-6">
        <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-gray-50 break-words min-w-0">{{ $item->label }}</h1>
        <x-help-button />
    </div>

    <x-help-panel name="published-item" />

    <section aria-label="Details" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 sm:px-6 py-5">
        <dl class="divide-y divide-gray-100 dark:divide-gray-700/60 text-sm">
            @foreach ($item->values as $key => $value)
                <div class="py-3 sm:grid sm:grid-cols-3 sm:gap-4">
                    <dt class="font-medium text-gray-700 dark:text-gray-200">{{ $labels[$key] }}</dt>
                    <dd class="mt-1 sm:mt-0 sm:col-span-2 text-gray-900 dark:text-gray-100 [overflow-wrap:anywhere]">{{ $value !== '' ? $value : 'Not set' }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
</div>
