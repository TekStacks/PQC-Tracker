@use(App\Support\Navigation)
@props(['heading', 'items'])

{{-- A heading in the sidebar and the sections listed under it. --}}
<div {{ $attributes }}>
    <h3 class="text-xs uppercase text-gray-500 dark:text-gray-400 font-semibold pl-3">{{ $heading }}</h3>
    <ul class="mt-3">
        @foreach ($items as $item)
            @php($active = Navigation::isActive($item))
            <li @class([
                'pl-4 pr-3 py-2 rounded-lg mb-0.5 last:mb-0 bg-linear-to-r',
                'from-brand-500/[0.12] dark:from-brand-500/[0.24] to-brand-500/[0.04]' => $active,
            ])>
                <a
                    @class([
                        'flex items-center truncate transition',
                        'text-brand-600 dark:text-brand-400' => $active,
                        'text-gray-800 dark:text-gray-100 hover:text-gray-900 dark:hover:text-white' => ! $active,
                    ])
                    href="{{ route($item['route']) }}"
                    @if ($active) aria-current="page" @endif
                >
                    <x-app.nav-icon :name="$item['key']" @class(['shrink-0 w-5 h-5', 'text-brand-500' => $active, 'text-gray-500 dark:text-gray-400' => ! $active]) />
                    <span class="text-sm font-medium ml-4">{{ $item['label'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</div>
