{{-- The vendor's fields as inputs. --}}
@use(App\Models\Vendor)

@php
    $input = 'block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40';
    $types = ['contact_email' => 'email', 'contract_renews_on' => 'date'];
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    @foreach (Vendor::FIELDS as $field => $label)
        @php($id = 'vendor-'.str_replace('_', '-', $field))
        <div @class(['sm:col-span-2' => $field === 'notes'])>
            <label for="{{ $id }}" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">{{ $label }}</label>
            @if ($field === 'role')
                <select id="{{ $id }}" wire:model="form.{{ $field }}" @error('form.'.$field) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror class="{{ $input }}">
                    <option value="">No role</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}">{{ $role->label() }}</option>
                    @endforeach
                </select>
            @elseif ($field === 'notes')
                <textarea id="{{ $id }}" wire:model="form.{{ $field }}" rows="3" @error('form.'.$field) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror class="{{ $input }} py-2"></textarea>
            @else
                <input id="{{ $id }}" wire:model="form.{{ $field }}" type="{{ $types[$field] ?? 'text' }}" autocomplete="off"
                    @if ($field === 'name') required @endif
                    @error('form.'.$field) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror class="{{ $input }}" />
            @endif
            @error('form.'.$field)
                <p id="{{ $id }}-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>
    @endforeach
</div>
