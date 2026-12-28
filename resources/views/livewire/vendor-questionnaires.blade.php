@use(App\Models\Questionnaire)
@use(Illuminate\Support\Number)

@php
    $input = 'block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40';
    $button = 'w-full sm:w-auto min-h-11 rounded-lg px-4 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500';
    $secondary = $button.' bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-600 text-gray-800 dark:text-gray-100 hover:bg-gray-50 dark:hover:bg-gray-700';
@endphp

<section aria-labelledby="section-questionnaires" class="mt-6 bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 sm:px-6 py-5">
    <h2 id="section-questionnaires" class="text-lg font-semibold text-gray-900 dark:text-gray-50 mb-4">Questionnaire rounds</h2>

    <div id="questionnaires-status" tabindex="-1" role="status" class="focus:outline-2 focus:outline-brand-500 rounded-lg">
        @if ($refusal)
            <p class="mb-4 rounded-lg bg-red-500/10 px-3 py-2 text-sm text-red-600 dark:text-red-400">{{ $refusal }}</p>
        @elseif ($notice)
            <p class="mb-4 rounded-lg bg-brand-50 dark:bg-brand-900/40 px-3 py-2 text-sm text-brand-800 dark:text-brand-100">{{ $notice }}</p>
        @endif
    </div>

    @if ($rounds->isEmpty())
        <p class="text-sm">No questionnaire rounds yet.</p>
    @else
        <ul class="divide-y divide-gray-100 dark:divide-gray-700/60">
            @foreach ($rounds as $round)
                <li wire:key="questionnaire-{{ $round->id }}" class="py-4 first:pt-0">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mb-3">
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-50 break-words">{{ $round->round_label }}</h3>
                        <span class="inline-flex items-center rounded-full bg-gray-100 dark:bg-gray-700 px-2.5 py-0.5 text-xs font-medium text-gray-800 dark:text-gray-100">{{ $round->status->label() }}</span>
                        @if ($canEdit)
                            <button type="button" id="questionnaire-edit-{{ $round->id }}" wire:click="edit({{ $round->id }})" aria-label="Edit round {{ $round->round_label }}"
                                class="ml-auto min-h-11 rounded-lg px-3 text-sm font-medium text-brand-600 dark:text-brand-400 hover:bg-brand-500/10 focus-visible:outline-2 focus-visible:outline-brand-500">Edit</button>
                        @endif
                    </div>
                    <dl class="grid gap-x-6 gap-y-2 grid-cols-2 sm:grid-cols-3 text-sm">
                        @foreach (Questionnaire::DATES as $field)
                            <div>
                                <dt class="font-medium text-gray-700 dark:text-gray-200">{{ Questionnaire::FIELDS[$field] }}</dt>
                                <dd class="mt-0.5 text-gray-900 dark:text-gray-100">{{ $round->{$field}?->format('M j, Y') ?? 'Not set' }}</dd>
                            </div>
                        @endforeach
                        <div>
                            <dt class="font-medium text-gray-700 dark:text-gray-200">{{ Questionnaire::FIELDS['hybrid_ml_kem'] }}</dt>
                            <dd class="mt-0.5 text-gray-900 dark:text-gray-100">{{ $round->hybridLabel() }}</dd>
                        </div>
                    </dl>
                    @if ($round->summary !== null)
                        <p class="mt-3 text-sm text-gray-900 dark:text-gray-100 break-words whitespace-pre-line">{{ $round->summary }}</p>
                    @endif

                    @if ($round->attachments->isNotEmpty())
                        <h4 class="sr-only">Files for round {{ $round->round_label }}</h4>
                        <ul class="mt-3 space-y-1">
                            @foreach ($round->attachments as $attachment)
                                <li wire:key="attachment-{{ $attachment->id }}" class="flex flex-wrap items-center gap-x-3 text-sm">
                                    <a href="{{ route('questionnaires.attachments.download', $attachment->id) }}"
                                        class="inline-flex items-center min-h-11 font-medium text-brand-600 dark:text-brand-400 underline break-all focus-visible:outline-2 focus-visible:outline-brand-500 rounded">{{ $attachment->file_name }}</a>
                                    <span class="text-gray-700 dark:text-gray-200">{{ Number::fileSize($attachment->size, maxPrecision: 1) }}</span>
                                    @if ($canEdit)
                                        <x-confirm-button action="deleteAttachment" :message="'Delete '.$attachment->file_name.'? The file is removed for good.'" :params="[$attachment->id]" confirm="Delete" aria-label="Delete {{ $attachment->file_name }}"
                                            class="ml-auto min-h-11 rounded-lg px-3 text-sm font-medium text-red-600 dark:text-red-400 hover:bg-red-500/10 focus-visible:outline-2 focus-visible:outline-red-500">Delete</x-confirm-button>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($canEdit)
                        @php($uploadId = "questionnaire-upload-{$round->id}")
                        <form wire:submit="attach({{ $round->id }})" class="mt-3 flex flex-col sm:flex-row sm:items-end gap-3" novalidate>
                            <div class="flex-1">
                                <label for="{{ $uploadId }}" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Attach a reply<span class="sr-only"> to round {{ $round->round_label }}</span> (PDF, DOCX or XLSX, up to 20 MB)</label>
                                <input id="{{ $uploadId }}" type="file" wire:model="uploads.{{ $round->id }}" accept=".pdf,.docx,.xlsx"
                                    @error('uploads.'.$round->id) aria-invalid="true" aria-describedby="{{ $uploadId }}-error" @enderror
                                    class="block w-full text-base sm:text-sm text-gray-900 dark:text-gray-100 file:mr-3 file:min-h-11 file:rounded-lg file:border-0 file:bg-gray-100 dark:file:bg-gray-700 file:px-4 file:text-sm file:font-semibold file:text-gray-800 dark:file:text-gray-100" />
                                <div id="{{ $uploadId }}-status" role="status">
                                    <p wire:loading wire:target="uploads.{{ $round->id }}" class="mt-1 text-sm text-gray-700 dark:text-gray-200">Uploading...</p>
                                    @error('uploads.'.$round->id)
                                        <p id="{{ $uploadId }}-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            <button type="submit" wire:loading.attr="disabled" wire:target="uploads.{{ $round->id }}, attach" aria-label="Attach to round {{ $round->round_label }}" class="{{ $secondary }} disabled:opacity-60 disabled:cursor-not-allowed">Attach</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    @if ($canEdit && $editingLabel === null && $vendor->retired_at !== null)
        <p class="mt-6 border-t border-gray-100 dark:border-gray-700/60 pt-5 text-sm text-gray-700 dark:text-gray-200">{{ $vendor->name }} is retired. Restore it before adding a round.</p>
    @elseif ($canEdit)
        <form wire:submit="saveRound" class="mt-6 border-t border-gray-100 dark:border-gray-700/60 pt-5 space-y-4" novalidate>
            <h3 class="text-base font-semibold text-gray-900 dark:text-gray-50 break-words">{{ $editingLabel === null ? 'Add a round' : "Edit round {$editingLabel}" }}</h3>

            <div class="grid gap-4 sm:grid-cols-2">
                @foreach (Questionnaire::FIELDS as $field => $label)
                    @php($id = 'questionnaire-'.str_replace('_', '-', $field))
                    <div @class(['sm:col-span-2' => $field === 'summary'])>
                        <label for="{{ $id }}" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">{{ $label }}</label>
                        @if ($field === 'status')
                            <select id="{{ $id }}" wire:model="form.status" @error('form.status') aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror class="{{ $input }}">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status->value }}">{{ $status->label() }}</option>
                                @endforeach
                            </select>
                        @elseif ($field === 'hybrid_ml_kem')
                            <select id="{{ $id }}" wire:model="form.hybrid_ml_kem" @error('form.hybrid_ml_kem') aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror class="{{ $input }}">
                                <option value="">Not known</option>
                                <option value="yes">Yes</option>
                                <option value="no">No</option>
                            </select>
                        @elseif ($field === 'summary')
                            <textarea id="{{ $id }}" wire:model="form.summary" rows="3" @error('form.summary') aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror class="{{ $input }} py-2"></textarea>
                        @else
                            <input id="{{ $id }}" wire:model="form.{{ $field }}" type="{{ $field === 'round_label' ? 'text' : 'date' }}" autocomplete="off"
                                @if ($field === 'round_label') required @endif
                                @error('form.'.$field) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror class="{{ $input }}" />
                        @endif
                        @error('form.'.$field)
                            <p id="{{ $id }}-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </div>

            <div class="flex flex-col sm:flex-row-reverse sm:justify-start gap-3">
                <button type="submit" class="{{ $button }} bg-brand-600 hover:bg-brand-700 text-white">{{ $editingLabel === null ? 'Add round' : 'Save round' }}</button>
                @if ($editingLabel !== null)
                    <button type="button" wire:click="cancel" class="{{ $secondary }}">Cancel</button>
                @endif
            </div>
        </form>
    @endif
</section>
