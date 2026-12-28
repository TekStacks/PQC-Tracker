@php
    use App\Enums\FindingMatch;
    use App\Support\ItemValues;
    use Illuminate\Support\Str;
@endphp

<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-7xl mx-auto"
    x-on:focus-element.window="$nextTick(() => document.querySelector($event.detail.selector)?.focus({ preventScroll: !! $event.detail.keep }))">
    <div class="flex min-w-0 items-center gap-1 mb-2">
        <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-gray-50 min-w-0">Review queue</h1>
        <x-help-button />
    </div>
    <p class="text-sm text-gray-600 dark:text-gray-300 mb-8">What the scans found that differs from the inventory. Nothing changes until it is accepted.</p>

    <x-help-panel name="review-queue" />


    <div id="review-queue-status" tabindex="-1" role="status" class="focus:outline-2 focus:outline-brand-500 rounded-lg">
        @if ($status)
            <p @class(['mb-6 rounded-lg px-3 py-2 text-sm',
                'bg-red-500/10 text-red-700 dark:text-red-300' => $refused,
                'bg-brand-50 dark:bg-brand-900/40 text-brand-800 dark:text-brand-100' => ! $refused])>{{ $status }}</p>
        @endif
    </div>

    @if ($batches->isEmpty())
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm">
            <x-empty-state title="Nothing to review" message="No findings wait for review." />
        </div>
    @endif

    @foreach ($batches as $batch)
        <section wire:key="batch-{{ $batch->id }}" aria-labelledby="batch-{{ $batch->id }}-heading" class="mb-10">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between mb-4">
                <div>
                    <h2 id="batch-{{ $batch->id }}-heading" class="text-lg font-semibold text-gray-900 dark:text-gray-50">{{ $batch->scanToken->name }}</h2>
                    <p class="text-sm text-gray-600 dark:text-gray-300">
                        <time datetime="{{ $batch->created_at->toIso8601String() }}">{{ $batch->created_at->format('M j, Y g:i A') }}</time>,
                        {{ $batch->findings->count() }} {{ Str::plural('finding', $batch->findings->count()) }}
                    </p>
                </div>
                <div class="flex flex-col gap-2 sm:flex-row sm:shrink-0">
                @php
                    $failed = $batch->findings->filter(fn ($finding) => \App\Actions\Findings\DismissScanErrors::applies($finding))->count();
                @endphp
                @if ($failed > 0)
                    <x-confirm-button action="dismissScanErrors" :message="'Dismiss '.$failed.' new '.\Illuminate\Support\Str::plural('finding', $failed).' with a scan error from '.$batch->scanToken->name.'? They stay out of the queue until a scan reports something else.'" :params="[$batch->id]" confirm="Dismiss" wire:loading.attr="disabled" wire:target="dismissScanErrors" aria-describedby="batch-{{ $batch->id }}-heading"
                        class="w-full sm:w-auto min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 px-4 text-sm font-semibold text-gray-700 dark:text-gray-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 disabled:opacity-50">Dismiss {{ $failed }} with a scan error</x-confirm-button>
                @endif
                <x-confirm-button action="acceptBatch" :message="'Accept '.($batch->findings->count() === 1 ? 'the finding' : 'all '.$batch->findings->count().' findings').' from '.$batch->scanToken->name.' with the default ticks? Fields you ticked or unticked by hand are not used.'" :params="[$batch->id]" confirm="Accept" wire:loading.attr="disabled" wire:target="acceptBatch" aria-describedby="batch-{{ $batch->id }}-heading"
                    class="w-full sm:w-auto sm:shrink-0 min-h-11 rounded-lg border border-brand-600 dark:border-brand-400 px-4 text-sm font-semibold text-brand-700 dark:text-brand-300 hover:bg-brand-50 dark:hover:bg-brand-900/40 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 disabled:opacity-50">{{ $batch->findings->count() === 1 ? 'Accept 1 finding' : 'Accept all '.$batch->findings->count() }} with the default ticks</x-confirm-button>
                </div>
            </div>

            <ul class="space-y-4">
                @foreach ($batch->findings as $finding)
                    @php
                        $label = $finding->item?->system_name ?? $finding->values['system_name'] ?? null;
                        $hostPort = "{$finding->host}:{$finding->port}";
                        $badge = match ($finding->match) {
                            FindingMatch::New => 'bg-brand-500/15 text-brand-800 dark:text-brand-100',
                            FindingMatch::Changed => 'bg-amber-500/15 text-amber-800 dark:text-amber-200',
                            FindingMatch::Unreachable => 'bg-red-500/15 text-red-700 dark:text-red-300',
                        };
                    @endphp
                    <li wire:key="finding-{{ $finding->id }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 py-4 sm:px-6">
                        <div class="flex flex-wrap items-start justify-between gap-2 mb-3">
                            <div class="min-w-0">
                                <h3 id="finding-{{ $finding->id }}-heading" tabindex="-1" class="focus:outline-2 focus:outline-brand-500 rounded-md font-semibold text-gray-900 dark:text-gray-50 break-words">{{ $label ?? $hostPort }}</h3>
                                @if ($label !== null)
                                    <p class="text-sm text-gray-600 dark:text-gray-300 break-all">{{ $hostPort }}</p>
                                @endif
                            </div>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badge }}">{{ $finding->match->label() }}</span>
                        </div>

                        @if ($finding->linkedItem === null)
                            <p class="mb-3 text-sm text-gray-600 dark:text-gray-300">
                                @if ($finding->match === FindingMatch::Changed)
                                    This item's results differ from the last ones. Accepting updates only the ticked fields.
                                @elseif ($finding->match === FindingMatch::Unreachable)
                                    This item did not answer. Accepting records the error and keeps its other values.
                                @elseif (filled($finding->values['scan_error'] ?? null))
                                    No TLS connection on this port. Dismiss it unless this service should be encrypted.
                                @else
                                    Not in Items yet. Accepting adds it.
                                @endif
                            </p>
                        @endif

                        @if ($finding->retiredItem !== null)
                            <p class="mb-3 text-sm text-gray-700 dark:text-gray-200">
                                Matches the retired item
                                <a href="{{ route('items.show', $finding->retiredItem->id) }}" class="inline-flex items-center min-h-11 font-medium text-brand-600 dark:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md">{{ $finding->retiredItem->label() }}</a>.
                                Accepting it creates a new item.
                            </p>
                        @endif

                        @if ($finding->linkedItem !== null)
                            <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between text-sm text-gray-700 dark:text-gray-200">
                                <div>
                                    <p>Linked to <a href="{{ route('items.show', $finding->linkedItem->id) }}" class="inline-flex items-center min-h-11 font-medium text-brand-600 dark:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md break-words">{{ $finding->linkedItem->label() }}</a></p>
                                    <p>Accepting it moves the item to {{ $hostPort }}.</p>
                                </div>
                                <button type="button" wire:click="unlink({{ $finding->id }})" wire:loading.attr="disabled" wire:target="unlink" aria-describedby="finding-{{ $finding->id }}-heading"
                                    class="w-full sm:w-auto shrink-0 min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 px-4 text-sm font-semibold text-gray-700 dark:text-gray-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 disabled:opacity-50">Unlink</button>
                            </div>
                        @endif

                        @if ($offered[$finding->id] === [])
                            <p class="text-sm">The item already has every value this finding reports.</p>
                        @else
                            {{-- One input per field: below sm each row stacks as the field, then Now and Scanned. --}}
                            <table class="block sm:table w-full sm:table-fixed text-left text-sm">
                                <thead class="hidden sm:table-header-group text-xs uppercase text-gray-500 dark:text-gray-400">
                                    <tr>
                                        <th scope="col" class="w-16 py-1 pr-2 font-semibold">Accept</th>
                                        <th scope="col" class="w-1/4 py-1 pr-4 font-semibold">Field</th>
                                        <th scope="col" class="py-1 pr-4 font-semibold">Now</th>
                                        <th scope="col" class="py-1 font-semibold">Scanned</th>
                                    </tr>
                                </thead>
                                <tbody class="block sm:table-row-group divide-y divide-gray-100 dark:divide-gray-700/60">
                                    @foreach ($offered[$finding->id] as $field)
                                        @php($id = "finding-{$finding->id}-{$field->field}")
                                        <tr wire:key="{{ $id }}" class="flex flex-wrap items-start sm:table-row py-2 sm:py-0">
                                            <td class="sm:py-1 sm:pr-2 sm:align-top">
                                                @if ($field->fixed)
                                                    <span class="flex min-h-11 min-w-11 items-center text-xs font-semibold text-gray-500 dark:text-gray-400">Moves</span>
                                                @else
                                                    <label for="{{ $id }}" class="flex min-h-11 min-w-11 items-center">
                                                        <input id="{{ $id }}" type="checkbox" name="ticked[{{ $finding->id }}][]" value="{{ $field->field }}"
                                                            wire:model="ticked.{{ $finding->id }}" @checked(in_array($field->field, $ticked[$finding->id] ?? [], true))
                                                            aria-describedby="{{ $id }}-now {{ $id }}-scanned"
                                                            class="h-5 w-5 rounded border-gray-300 dark:border-gray-600 text-brand-600 focus-visible:outline-2 focus-visible:outline-brand-500" />
                                                    </label>
                                                @endif
                                            </td>
                                            <th scope="row" class="flex-1 min-w-0 sm:py-1 sm:pr-4 sm:align-top font-medium text-gray-700 dark:text-gray-200">
                                                <label @if (! $field->fixed) for="{{ $id }}" @endif class="flex min-h-11 flex-col justify-center">
                                                    <span>{{ ItemValues::label($field->field) }}</span>
                                                    @if ($field->suggestion)
                                                        <span class="block text-xs font-normal text-gray-500 dark:text-gray-400">Suggested</span>
                                                    @endif
                                                </label>
                                            </th>
                                            <td id="{{ $id }}-now" class="basis-full sm:py-3 sm:pr-4 sm:align-top [overflow-wrap:anywhere]"><span class="sm:hidden font-medium text-gray-500 dark:text-gray-400">Now: </span>{{ ItemValues::format($field->field, $field->now) }}</td>
                                            <td id="{{ $id }}-scanned" class="basis-full sm:py-3 sm:align-top [overflow-wrap:anywhere] text-gray-900 dark:text-gray-100"><span class="sm:hidden font-medium text-gray-500 dark:text-gray-400">Scanned: </span>{{ ItemValues::format($field->field, $field->scanned) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>

                            @error("finding.{$finding->id}")
                                <p id="finding-{{ $finding->id }}-error" tabindex="-1" class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror

                        @endif

                        <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end">
                            @if ($offered[$finding->id] !== [])
                                <button type="button" wire:click="accept({{ $finding->id }})" wire:loading.attr="disabled" wire:target="accept" aria-describedby="finding-{{ $finding->id }}-heading"
                                    class="w-full sm:w-auto min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 disabled:opacity-50">Accept ticked fields</button>
                            @endif
                            <button type="button" x-data="{ sure: false }" x-on:click="if (sure) { sure = false; $wire.dismiss({{ $finding->id }}) } else { sure = true }" x-on:click.outside="sure = false" x-on:blur="sure = false" x-on:keydown.escape="sure = false" wire:loading.attr="disabled" wire:target="dismiss" aria-describedby="finding-{{ $finding->id }}-heading"
                                class="w-full sm:w-auto min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 px-4 text-sm font-semibold text-gray-700 dark:text-gray-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 disabled:opacity-50"><span x-show="! sure">Dismiss</span><span x-show="sure" x-cloak>Press again to dismiss</span></button>

                            @if ($finding->match === FindingMatch::New && count($linkable) > 0)
                                <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:ml-auto">
                                    <div class="w-full sm:w-72">
                                        <label for="finding-{{ $finding->id }}-link" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Link to an item</label>
                                        <select id="finding-{{ $finding->id }}-link" wire:model="links.{{ $finding->id }}"
                                            @error("link.{$finding->id}") aria-invalid="true" aria-describedby="finding-{{ $finding->id }}-heading finding-{{ $finding->id }}-link-error" @else aria-describedby="finding-{{ $finding->id }}-heading" @enderror
                                            class="block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40">
                                            <option value="">Choose an item</option>
                                            @foreach ($linkable as $item)
                                                <option value="{{ $item->id }}">{{ $item->system_name !== null && $item->host !== null ? "{$item->system_name} ({$item->hostPort()})" : $item->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <button type="button" wire:click="link({{ $finding->id }})" wire:loading.attr="disabled" wire:target="link" aria-describedby="finding-{{ $finding->id }}-heading"
                                        class="w-full sm:w-auto min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700 px-4 text-sm font-semibold text-gray-700 dark:text-gray-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 disabled:opacity-50">Link</button>
                                </div>
                            @endif
                        </div>

                        @error("link.{$finding->id}")
                            <p id="finding-{{ $finding->id }}-link-error" tabindex="-1" class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</div>
