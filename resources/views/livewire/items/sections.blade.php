{{-- The Scan, Ownership and Remediation sections: inputs for an Editor, values for a Viewer. A new item has no $item. --}}
@use(App\Livewire\Forms\ItemForm)
@use(App\Models\Item)
@use(App\Support\ItemValues)

@php
    $values = $item?->auditValues() ?? [];
    $numbers = ['port', 'cert_key_bits', 'secrecy_years'];
    $dates = ['cert_expires_on', 'last_scan_on', 'target_date'];
    $long = ['cert_sans', 'notes', 'scan_error', 'remediation_notes'];
    $input = 'block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40';
@endphp

@foreach (ItemForm::SECTIONS as $section => $fields)
    <section aria-labelledby="section-{{ Str::slug($section) }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 sm:px-6 py-5">
        <h2 id="section-{{ Str::slug($section) }}" class="text-lg font-semibold text-gray-900 dark:text-gray-50 mb-4">{{ $section }}</h2>

        @if ($canEdit)
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($fields as $field)
                    @php($id = 'item-'.str_replace('_', '-', $field))
                    <div @class(['sm:col-span-2' => in_array($field, $long, true)])>
                        <label for="{{ $id }}" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">{{ Item::FIELDS[$field] }}</label>
                        @switch($field)
                            @case('vendor_id')
                                <select id="{{ $id }}" wire:model="form.{{ $field }}" @error('form.'.$field) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror class="{{ $input }}">
                                    <option value="">No vendor</option>
                                    @foreach ($vendors as $vendorId => $name)
                                        <option value="{{ $vendorId }}">{{ $name }}</option>
                                    @endforeach
                                </select>
                                @break
                            @case('vendor_run')
                                <select id="{{ $id }}" wire:model="form.{{ $field }}" @error('form.'.$field) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror class="{{ $input }}">
                                    <option value="">Not known</option>
                                    <option value="1">Yes</option>
                                    <option value="0">No</option>
                                </select>
                                @break
                            @case('priority')
                                <select id="{{ $id }}" wire:model="form.{{ $field }}" @error('form.'.$field) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror class="{{ $input }}">
                                    @foreach ($priorities as $priority)
                                        <option value="{{ $priority->value }}">{{ $priority->label() }}</option>
                                    @endforeach
                                </select>
                                @break
                            @case('remediation_status')
                                <select id="{{ $id }}" wire:model="form.{{ $field }}" @error('form.'.$field) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror class="{{ $input }}">
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status->value }}">{{ $status->label() }}</option>
                                    @endforeach
                                </select>
                                @break
                            @default
                                @if (in_array($field, $long, true))
                                    <textarea id="{{ $id }}" wire:model="form.{{ $field }}" rows="3" @error('form.'.$field) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror class="{{ $input }} py-2"></textarea>
                                @else
                                    <input id="{{ $id }}" wire:model="form.{{ $field }}" autocomplete="off"
                                        type="{{ in_array($field, $numbers, true) ? 'number' : (in_array($field, $dates, true) ? 'date' : 'text') }}"
                                        @if ($field === 'port') placeholder="443" min="1" max="65535" @elseif (in_array($field, $numbers, true)) min="0" @endif
                                        @error('form.'.$field) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror class="{{ $input }}" />
                                @endif
                        @endswitch
                        @error('form.'.$field)
                            <p id="{{ $id }}-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                    @if ($field === 'cert_expires_on' && $item)
                        <div>
                            <p class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Days to expiry</p>
                            <p class="min-h-11 flex items-center text-sm tabular-nums">{{ $item->daysToExpiry() }}</p>
                        </div>
                    @endif
                @endforeach
                @if ($section === 'Remediation' && $item)
                    <div>
                        <p class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">First seen</p>
                        <p class="min-h-11 flex items-center text-sm">{{ ItemValues::format('first_seen_on', $item->first_seen_on->toDateString()) }}</p>
                    </div>
                @endif
            </div>
        @else
            <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-2 text-sm">
                @foreach ($fields as $field)
                    @php($key = $field === 'vendor_id' ? 'vendor' : $field)
                    <div @class(['sm:col-span-2' => in_array($field, $long, true)])>
                        <dt class="font-medium text-gray-700 dark:text-gray-200">{{ Item::FIELDS[$field] }}</dt>
                        <dd class="mt-0.5 break-words whitespace-pre-line text-gray-900 dark:text-gray-100">{{ ItemValues::format($key, $values[$key] ?? null) }}</dd>
                    </div>
                    @if ($field === 'cert_expires_on')
                        <div>
                            <dt class="font-medium text-gray-700 dark:text-gray-200">Days to expiry</dt>
                            <dd class="mt-0.5 tabular-nums text-gray-900 dark:text-gray-100">{{ $item->daysToExpiry() }}</dd>
                        </div>
                    @endif
                @endforeach
                @if ($section === 'Remediation')
                    <div>
                        <dt class="font-medium text-gray-700 dark:text-gray-200">First seen</dt>
                        <dd class="mt-0.5 text-gray-900 dark:text-gray-100">{{ ItemValues::format('first_seen_on', $item->first_seen_on->toDateString()) }}</dd>
                    </div>
                @endif
            </dl>
        @endif
    </section>
@endforeach
