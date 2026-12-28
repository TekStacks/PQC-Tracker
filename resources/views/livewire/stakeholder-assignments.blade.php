<section aria-labelledby="{{ $kind }}-section-stakeholders" class="mt-6 bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 sm:px-6 py-5">
    <h2 id="{{ $kind }}-section-stakeholders" class="text-lg font-semibold text-gray-900 dark:text-gray-50 mb-4">Stakeholders</h2>

    <div id="{{ $kind }}-stakeholders-status" tabindex="-1" role="status" class="focus:outline-2 focus:outline-brand-500 rounded-lg">
        @if ($refusal)
            <p class="mb-4 rounded-lg bg-red-500/10 px-3 py-2 text-sm text-red-600 dark:text-red-400">{{ $refusal }}</p>
        @elseif ($notice)
            <p class="mb-4 rounded-lg bg-brand-50 dark:bg-brand-900/40 px-3 py-2 text-sm text-brand-800 dark:text-brand-100">{{ $notice }}</p>
        @endif
    </div>

    @if ($assigned->isEmpty())
        <p class="text-sm">No stakeholders assigned.</p>
    @else
        <ul class="divide-y divide-gray-100 dark:divide-gray-700/60 text-sm">
            @foreach ($assigned as $stakeholder)
                <li wire:key="{{ $kind }}-stakeholder-{{ $stakeholder->id }}" class="py-1 flex items-center gap-4">
                    <div class="flex-1 min-w-0 sm:flex sm:items-center sm:gap-4">
                        <a href="{{ route('stakeholders.show', $stakeholder->id) }}" class="inline-flex items-center min-h-11 font-medium text-gray-900 dark:text-gray-100 hover:text-brand-600 dark:hover:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md [overflow-wrap:anywhere]">{{ $stakeholder->name }}@if ($stakeholder->deactivated_at !== null) (deactivated)@endif</a>
                        <span class="block text-gray-600 dark:text-gray-300 break-words">{{ $stakeholder->title }}</span>
                    </div>
                    @if ($canEdit)
                        <button type="button" wire:click="remove({{ $stakeholder->id }})" aria-label="Remove {{ $stakeholder->name }}" class="min-h-11 rounded-lg px-3 text-sm font-medium text-red-600 dark:text-red-400 hover:bg-red-500/10 focus-visible:outline-2 focus-visible:outline-brand-500">Remove</button>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    @if ($canEdit && $options === [])
        <p class="mt-4 text-sm">{{ $noneLeft }} <a href="{{ route('stakeholders') }}" class="inline-flex items-center min-h-11 font-medium text-brand-600 dark:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md">Add a stakeholder</a></p>
    @elseif ($canEdit)
        <form wire:submit="assignStakeholder" class="mt-4" novalidate>
            <label for="{{ $kind }}-assign-stakeholder" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Assign stakeholder</label>
            <div class="flex flex-col sm:flex-row gap-3">
                <select id="{{ $kind }}-assign-stakeholder" wire:model="assign"
                    @error('assign') aria-invalid="true" aria-describedby="{{ $kind }}-assign-stakeholder-error" @enderror
                    class="block w-full sm:max-w-sm min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40">
                    <option value="">Choose a stakeholder</option>
                    @foreach ($options as $optionId => $name)
                        <option value="{{ $optionId }}">{{ $name }}</option>
                    @endforeach
                </select>
                <button type="submit" class="w-full sm:w-auto min-h-11 rounded-lg px-4 text-sm font-semibold bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 text-gray-800 dark:text-gray-100 hover:bg-gray-50 dark:hover:bg-gray-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Assign</button>
            </div>
            @error('assign')
                <p id="{{ $kind }}-assign-stakeholder-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </form>
    @endif
</section>
