@props(['title', 'rows'])

@php($id = 'dashboard-'.\Illuminate\Support\Str::slug($title))

{{-- One heading and a row per count, each row opening the items list with its filter. --}}
<section class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-2" aria-labelledby="{{ $id }}">
    <h2 id="{{ $id }}" class="text-sm font-medium text-gray-600 dark:text-gray-300 px-3 pt-2 mb-1">{{ $title }}</h2>
    <ul>
        @foreach ($rows as $row)
            <li>
                <a href="{{ route('items', $row['filter']) }}" class="flex items-center justify-between gap-3 min-h-11 rounded-lg px-3 py-1 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">
                    <span>{{ $row['label'] }}</span>
                    <span class="text-base font-semibold tabular-nums text-gray-900 dark:text-gray-50">{{ $row['count'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</section>
