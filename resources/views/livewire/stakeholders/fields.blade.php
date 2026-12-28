{{-- The stakeholder's fields as inputs. --}}
@php
    $input = 'block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40';
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    @foreach (['name' => ['Name', 'text'], 'email' => ['Email', 'email'], 'title' => ['Title', 'text']] as $field => [$label, $type])
        @php($id = 'stakeholder-'.$field)
        <div>
            <label for="{{ $id }}" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">{{ $label }}</label>
            <input id="{{ $id }}" wire:model="form.{{ $field }}" type="{{ $type }}" autocomplete="off"
                @if ($field !== 'title') required @endif
                @error('form.'.$field) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror class="{{ $input }}" />
            @error('form.'.$field)
                <p id="{{ $id }}-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>
    @endforeach
    <label for="stakeholder-digest-enabled" class="flex items-center gap-3 min-h-11 sm:mt-6 text-sm font-medium text-gray-700 dark:text-gray-200">
        <input id="stakeholder-digest-enabled" wire:model="form.digest_enabled" type="checkbox" class="size-5 rounded border-gray-300 dark:border-gray-600 text-brand-600 focus-visible:outline-2 focus-visible:outline-brand-500" />
        Monthly digest
    </label>
</div>
