{{-- The Branding tab: who the tracker says it belongs to, the logos and accent color it shows, and its mail signature. --}}
@use(App\Support\Logo)
<section aria-labelledby="organization" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-5 sm:p-6">
    <h2 id="organization" class="text-lg font-semibold text-gray-900 dark:text-gray-50">Organization</h2>
    <form wire:submit="saveOrganizationName" class="mt-4 space-y-4" novalidate>
        <div>
            <label for="organization-name" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Organization name</label>
            <input id="organization-name" type="text" wire:model="organizationName" maxlength="100" autocomplete="organization"
                aria-describedby="organization-name-hint @error('organizationName') organization-name-error @enderror"
                @error('organizationName') aria-invalid="true" @enderror
                class="block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40" />
            <p id="organization-name-hint" class="mt-1 text-sm text-gray-500 dark:text-gray-400">Named in mail, help, the sign-in page, invitations and the workbook download. Leave blank to name no organization.</p>
            @error('organizationName')
                <p id="organization-name-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex justify-end">
            <button type="submit" class="min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Save name</button>
        </div>

        @include('livewire.settings-page-messages', ['control' => 'organization-name'])
    </form>
</section>

<section aria-labelledby="logos" class="mt-6 bg-white dark:bg-gray-800 rounded-xl shadow-sm p-5 sm:p-6">
    <h2 id="logos" class="text-lg font-semibold text-gray-900 dark:text-gray-50">Logos</h2>
    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">PNG, JPEG or WebP, up to 2 MB. Wide shows in the menu and on the sign-in page; square in narrow spaces, mail and the browser tab. An empty slot shows another, so one wide on light logo is enough.</p>

    <ul class="mt-4 grid gap-4 sm:grid-cols-2">
        @foreach (Logo::SLOTS as $slot => $label)
            @php($own = Logo::ownUrl($slot))
            @php($shown = Logo::resolve($slot))
            @php($id = 'logo-'.str_replace('_', '-', $slot))
            <li wire:key="{{ $id }}" class="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-50">{{ ucfirst($label) }}</h3>
                <div @class(['mt-2 flex h-24 items-center justify-center rounded-lg px-3', 'bg-gray-900' => str_ends_with($slot, 'dark'), 'bg-gray-50 border border-gray-200 dark:border-gray-700' => str_ends_with($slot, 'light')])>
                    @if ($own)
                        <img src="{{ $own }}" alt="The {{ $label }} logo" class="max-h-20 max-w-full object-contain" />
                    @else
                        <p @class(['text-sm text-center', 'text-gray-200' => str_ends_with($slot, 'dark'), 'text-gray-700' => str_ends_with($slot, 'light')])>Empty. Shows {{ $shown ? 'the '.Logo::SLOTS[$shown].' logo' : 'the stock mark' }}.</p>
                    @endif
                </div>

                <form wire:submit="uploadLogo('{{ $slot }}')" class="mt-3 space-y-3" novalidate>
                    <label for="{{ $id }}" class="block text-sm font-medium text-gray-700 dark:text-gray-200">{{ $own ? 'Replace' : 'Choose' }} the {{ $label }} logo</label>
                    <input id="{{ $id }}" type="file" wire:model="logos.{{ $slot }}" accept="image/png,image/jpeg,image/webp"
                        @error('logos.'.$slot) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror
                        class="block w-full text-base sm:text-sm text-gray-900 dark:text-gray-100 file:mr-3 file:min-h-11 file:rounded-lg file:border-0 file:bg-gray-100 dark:file:bg-gray-700 file:px-4 file:text-sm file:font-semibold file:text-gray-800 dark:file:text-gray-100" />
                    <div role="status">
                        <p wire:loading wire:target="logos.{{ $slot }}" class="text-sm text-gray-700 dark:text-gray-200">Uploading...</p>
                        @error('logos.'.$slot)
                            <p id="{{ $id }}-error" class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="flex flex-wrap justify-end gap-2">
                        @if ($own)
                            <x-confirm-button action="removeLogo" :params="[$slot]" :message="'Remove the '.$label.' logo? Each slot showing it shows the next logo or the stock mark.'" confirm="Remove" aria-label="Remove the {{ $label }} logo"
                                class="min-h-11 rounded-lg px-3 text-sm font-medium text-red-600 dark:text-red-400 hover:bg-red-500/10 focus-visible:outline-2 focus-visible:outline-red-500">Remove</x-confirm-button>
                        @endif
                        <button type="submit" wire:loading.attr="disabled" wire:target="logos.{{ $slot }}, uploadLogo" aria-label="Upload the {{ $label }} logo"
                            class="min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 disabled:opacity-60 disabled:cursor-not-allowed">Upload</button>
                    </div>

                    @include('livewire.settings-page-messages', ['control' => 'logo-'.$slot])
                </form>
            </li>
        @endforeach
    </ul>
</section>

<section aria-labelledby="accent" class="mt-6 bg-white dark:bg-gray-800 rounded-xl shadow-sm p-5 sm:p-6">
    <h2 id="accent" class="text-lg font-semibold text-gray-900 dark:text-gray-50">Accent color</h2>
    <form wire:submit="saveAccentColor" class="mt-4 space-y-4" novalidate>
        <div>
            <label for="accent-color" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Accent color</label>
            <div class="flex items-center gap-3">
                {{-- Shows the stock blue while the field is blank, without typing it into the field. --}}
                <input type="color" value="{{ $accentColor !== '' ? $accentColor : \App\Support\Accent::STOCK }}" aria-label="Pick the accent color" tabindex="-1"
                    x-bind:value="$wire.accentColor || @js(\App\Support\Accent::STOCK)" x-on:input="$wire.accentColor = $event.target.value"
                    class="h-11 w-14 shrink-0 cursor-pointer rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 p-1" />
                <input id="accent-color" type="text" wire:model="accentColor" maxlength="7" placeholder="{{ \App\Support\Accent::STOCK }}" spellcheck="false" autocomplete="off"
                    aria-describedby="accent-color-hint @error('accentColor') accent-color-error @enderror"
                    @error('accentColor') aria-invalid="true" @enderror
                    class="block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 font-mono text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40" />
            </div>
            <p id="accent-color-hint" class="mt-1 text-sm text-gray-500 dark:text-gray-400">Colors buttons, links and highlights in the app and its mail, from the next page you open. Its shades are worked out for you, made lighter or darker where needed to keep text readable in light and dark.</p>
            @error('accentColor')
                <p id="accent-color-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-wrap justify-end gap-2">
            @if (\App\Support\Accent::color())
                <button type="button" wire:click="clearAccentColor"
                    class="min-h-11 rounded-lg px-3 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 focus-visible:outline-2 focus-visible:outline-brand-500">Use the stock color</button>
            @endif
            <button type="submit" class="min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Save color</button>
        </div>

        @include('livewire.settings-page-messages', ['control' => 'accent-color'])
    </form>
</section>

<section aria-labelledby="mail" class="mt-6 bg-white dark:bg-gray-800 rounded-xl shadow-sm p-5 sm:p-6">
    <h2 id="mail" class="text-lg font-semibold text-gray-900 dark:text-gray-50">Mail</h2>
    <form wire:submit="saveSignature" class="mt-4 space-y-4" novalidate>
        <div>
            <label for="signature" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Signature</label>
            <textarea id="signature" wire:model="signature" rows="3" maxlength="500" placeholder="{{ config('app.name') }}"
                aria-describedby="signature-hint @error('signature') signature-error @enderror"
                @error('signature') aria-invalid="true" @enderror
                class="block w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 py-2 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40"></textarea>
            <p id="signature-hint" class="mt-1 text-sm text-gray-500 dark:text-gray-400">Follows "Regards," on invitations and account notices. Leave blank for the app's name.</p>
            @error('signature')
                <p id="signature-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex justify-end">
            <button type="submit" class="min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Save signature</button>
        </div>

        @include('livewire.settings-page-messages', ['control' => 'signature'])
    </form>
</section>
