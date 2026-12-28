<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-3xl mx-auto"
    x-on:focus-first-error.window="$nextTick(() => document.querySelector('[aria-invalid=&quot;true&quot;]')?.focus())"
    x-on:focus-element.window="$nextTick(() => document.querySelector($event.detail.selector)?.focus())">
    <div class="flex min-w-0 items-center gap-1 mb-8">
        <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-gray-50 min-w-0">Settings</h1>
        <x-help-button />
    </div>

    <x-help-panel name="settings" />

    <nav aria-label="Settings sections" class="mb-6 flex gap-2 border-b border-gray-200 dark:border-gray-700">
        @foreach (['general' => 'General', 'branding' => 'Branding'] as $key => $label)
            @php($current = $branding === ($key === 'branding'))
            <a href="{{ $key === 'general' ? route('settings') : route('settings', ['tab' => $key]) }}" @if ($current) aria-current="page" @endif
                @class(['flex items-center min-h-11 px-3 -mb-px border-b-2 text-sm font-medium focus-visible:outline-2 focus-visible:outline-brand-500 rounded-t-md', 'border-brand-600 text-brand-700 dark:border-brand-400 dark:text-brand-300' => $current, 'border-transparent text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-gray-50' => ! $current])>{{ $label }}</a>
        @endforeach
    </nav>

    @if ($branding)
        @include('livewire.settings-page-branding')
    @else
    <section aria-labelledby="microsoft-sign-in" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm p-5 sm:p-6 space-y-8">
        <h2 id="microsoft-sign-in" class="text-lg font-semibold text-gray-900 dark:text-gray-50">Microsoft sign-in</h2>

        <form wire:submit="save" class="space-y-4" novalidate>
            <div>
                <label for="display-name" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Display name</label>
                <input id="display-name" type="text" wire:model="display_name" maxlength="60" autocomplete="off" placeholder="Microsoft"
                    aria-describedby="display-name-hint @error('display_name') display-name-error @enderror"
                    @error('display_name') aria-invalid="true" @enderror
                    class="block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40" />
                <p id="display-name-hint" class="mt-1 text-sm text-gray-500 dark:text-gray-400">Shown on the sign-in button. Leave blank for "Sign in with Microsoft".</p>
                @error('display_name')
                    <p id="display-name-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="issuer-url" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Issuer URL</label>
                <input id="issuer-url" type="url" wire:model="issuer_url" autocomplete="off" required placeholder="https://login.microsoftonline.com/&lt;tenant id&gt;/v2.0"
                    aria-describedby="issuer-url-hint @error('issuer_url') issuer-url-error @enderror"
                    @error('issuer_url') aria-invalid="true" @enderror
                    class="block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40" />
                <p id="issuer-url-hint" class="mt-1 text-sm text-gray-500 dark:text-gray-400">Exactly as Entra writes it, including any trailing slash.</p>
                @error('issuer_url')
                    <p id="issuer-url-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="client-id" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Client ID</label>
                <input id="client-id" type="text" wire:model="client_id" autocomplete="off" required
                    @error('client_id') aria-invalid="true" aria-describedby="client-id-error" @enderror
                    class="block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40" />
                @error('client_id')
                    <p id="client-id-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="client-secret" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Client secret</label>
                <input id="client-secret" type="password" wire:model="client_secret" autocomplete="new-password"
                    aria-describedby="client-secret-hint @error('client_secret') client-secret-error @enderror"
                    @error('client_secret') aria-invalid="true" @enderror
                    class="block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40" />
                <p id="client-secret-hint" class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $secretSaved ? 'A secret is saved. Leave this blank to keep it, or enter a new one to replace it.' : 'Enter the secret from the app registration.' }}</p>
                @error('client_secret')
                    <p id="client-secret-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="allowed-domains" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Allowed email domains</label>
                <textarea id="allowed-domains" wire:model="allowed_domains" rows="3" autocomplete="off" placeholder="example.com"
                    aria-describedby="allowed-domains-hint @error('allowed_domains') allowed-domains-error @enderror"
                    @error('allowed_domains') aria-invalid="true" @enderror
                    class="block w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 py-2 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40"></textarea>
                <p id="allowed-domains-hint" class="mt-1 text-sm text-gray-500 dark:text-gray-400">One per line, or separated by commas. Someone whose Microsoft account confirms an email at one of these domains gets an account with the role below the first time they sign in. Only the exact domain matches. Leave empty to add people only on the Users page.</p>
                @error('allowed_domains')
                    <p id="allowed-domains-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="default-role" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Role for new people</label>
                <select id="default-role" wire:model="default_role"
                    aria-describedby="default-role-hint @error('default_role') default-role-error @enderror"
                    @error('default_role') aria-invalid="true" @enderror
                    class="block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40">
                    <option value="">No one joins on their own</option>
                    @foreach ($roles as $option)
                        <option value="{{ $option->value }}">{{ $option->label() }}</option>
                    @endforeach
                </select>
                <p id="default-role-hint" class="mt-1 text-sm text-gray-500 dark:text-gray-400">Admin is not offered: an Admin is always added on the Users page.</p>
                @error('default_role')
                    <p id="default-role-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div id="test-result" role="status" class="space-y-1 text-sm">
                <p wire:loading wire:target="test" class="text-gray-600 dark:text-gray-300">Testing...</p>
                @if ($testPassed !== null)
                    <p @class(['rounded-lg px-3 py-2', 'bg-green-500/10 text-green-700 dark:text-green-400' => $testPassed, 'bg-red-500/10 text-red-600 dark:text-red-400' => ! $testPassed])>
                        <span class="font-semibold">{{ $testPassed ? 'Test passed.' : 'Test failed.' }}</span> {{ $testMessage }}
                    </p>
                @endif
                @if ($settings)
                    <p class="text-gray-600 dark:text-gray-300">{{ $settings->tested_at ? 'Test passed '.$settings->tested_at->format('M j, Y g:i A').'.' : 'Not tested since the provider was last changed.' }}</p>
                @endif
            </div>

            <div class="flex flex-wrap gap-2 justify-end">
                <button type="button" wire:click="test" wire:target="test" wire:loading.attr="aria-disabled" wire:loading.class="opacity-60 cursor-wait" class="min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700/60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Test</button>
                <button type="submit" class="min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Save</button>
            </div>

            @include('livewire.settings-page-messages', ['control' => 'save'])
        </form>

        @if ($settings)
            <section aria-labelledby="only-way-in" class="pt-6 border-t border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between gap-4">
                    <h3 id="only-way-in" class="text-sm font-semibold text-gray-900 dark:text-gray-50">Only allow sign in with {{ $settings->label() }}</h3>
                    <x-confirm-button action="setOnlyWayIn" :message="'Only allow sign in with '.$settings->label().'? Passwords stop working for everyone, you included. If '.$settings->label().' stops working, only someone with access to the server can turn this off.'" :params="[! $settings->only_way_in]" :ask="! $settings->only_way_in" confirm="Turn on" role="switch" aria-checked="{{ $settings->only_way_in ? 'true' : 'false' }}" aria-labelledby="only-way-in"
                        @class(['relative inline-flex h-7 w-12 shrink-0 rounded-full transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500', 'bg-brand-600' => $settings->only_way_in, 'bg-gray-300 dark:bg-gray-600' => ! $settings->only_way_in])>
                        <span @class(['inline-block h-6 w-6 mt-0.5 rounded-full bg-white shadow transition-transform', 'translate-x-5.5' => $settings->only_way_in, 'translate-x-0.5' => ! $settings->only_way_in])></span>
                    </x-confirm-button>
                </div>
                @include('livewire.settings-page-messages', ['control' => 'only-way-in'])
                @if ($settings->only_way_in)
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">Only {{ $settings->label() }} signs in to the tracker. Password sign-in is off for everyone.</p>
                @else
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">Turns password sign-in off for everyone. It needs:</p>
                    <ul class="mt-2 space-y-1 text-sm text-gray-800 dark:text-gray-100">
                        @foreach ([
                            [$settings->tested_at !== null, $settings->tested_at ? 'Test passed '.$settings->tested_at->format('M j, Y g:i A').'.' : 'Test the saved provider.'],
                            [$signedInAfterTest, $signedInAfterTest ? "You signed in with {$settings->label()} after the Test." : "Sign in with {$settings->label()} yourself after the Test."],
                            [$linkedAdmin, $linkedAdmin ? "An active Admin is linked to {$settings->label()}." : "No Admin is linked to {$settings->label()} yet."],
                        ] as [$met, $line])
                            <li class="flex gap-2">
                                <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" @class(['w-5 h-5 shrink-0', 'text-green-600 dark:text-green-400' => $met, 'text-red-600 dark:text-red-400' => ! $met])>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $met ? 'M4 10.5l4 4 8-9' : 'M5 5l10 10M15 5L5 15' }}" />
                                </svg>
                                <span><span class="sr-only">{{ $met ? 'Done:' : 'Missing:' }}</span> {{ $line }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section aria-labelledby="debug" class="pt-6 border-t border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between gap-4">
                    <h3 id="debug" class="text-sm font-semibold text-gray-900 dark:text-gray-50">Debug</h3>
                    <x-confirm-button action="setDebug" :message="'Turn on debug? The next person to sign in with '.$settings->label().', whoever it is, has what '.$settings->label().' sent about them, such as their name and email, shown here for five minutes.'" :params="[! $settings->debug]" :ask="! $settings->debug" confirm="Turn on" role="switch" aria-checked="{{ $settings->debug ? 'true' : 'false' }}" aria-labelledby="debug"
                        @class(['relative inline-flex h-7 w-12 shrink-0 rounded-full transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500', 'bg-brand-600' => $settings->debug, 'bg-gray-300 dark:bg-gray-600' => ! $settings->debug])>
                        <span @class(['inline-block h-6 w-6 mt-0.5 rounded-full bg-white shadow transition-transform', 'translate-x-5.5' => $settings->debug, 'translate-x-0.5' => ! $settings->debug])></span>
                    </x-confirm-button>
                </div>
                @include('livewire.settings-page-messages', ['control' => 'debug'])
                @if ($settings->debug)
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">Debug is on. The next sign-in with {{ $settings->label() }} is recorded here, then debug turns itself off. Sign in with {{ $settings->label() }} in a private window, then reload this page.</p>
                @else
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">Debug is off. Turn it on to see what {{ $settings->label() }} sends for the next sign-in and why the tracker lets that person in or not.</p>
                @endif

                @if ($attempt)
                    <dl class="mt-4 space-y-3 text-sm">
                        <div>
                            <dt class="text-xs text-gray-500 dark:text-gray-400">Last sign-in recorded</dt>
                            <dd class="text-gray-800 dark:text-gray-100">{{ \Illuminate\Support\Carbon::createFromTimestamp($attempt['at'])->format('M j, Y g:i:s A') }}, kept until {{ \Illuminate\Support\Carbon::createFromTimestamp($attempt['at'] + \App\Auth\Oidc\OidcDebug::TTL_SECONDS)->format('g:i:s A') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gray-500 dark:text-gray-400">Shown to the person</dt>
                            <dd class="text-gray-800 dark:text-gray-100">{{ $attempt['outcome'] }}</dd>
                        </div>
                        @if ($attempt['reason'])
                            <div>
                                <dt class="text-xs text-gray-500 dark:text-gray-400">Refused at</dt>
                                <dd class="font-mono text-gray-800 dark:text-gray-100">{{ $attempt['reason'] }}</dd>
                            </div>
                        @endif
                        @if ($attempt['verdict'])
                            <div>
                                <dt class="text-xs text-gray-500 dark:text-gray-400">Email</dt>
                                <dd class="text-gray-800 dark:text-gray-100">{{ $attempt['verdict'] }}</dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-xs text-gray-500 dark:text-gray-400">Claims from {{ $settings->label() }}</dt>
                            @if ($attempt['claims'] === null)
                                <dd class="text-gray-800 dark:text-gray-100">None kept: the sign-in stopped before the tracker had a token that passed its checks.</dd>
                            @else
                                <dd>
                                    <dl class="mt-1 divide-y divide-gray-100 dark:divide-gray-700/60 font-mono text-xs">
                                        @foreach ($attempt['claims'] as $claim => $value)
                                            <div class="flex flex-col sm:flex-row gap-x-4 py-1.5">
                                                <dt class="shrink-0 sm:w-64 break-all text-gray-500 dark:text-gray-400">{{ $claim }}</dt>
                                                <dd class="break-all text-gray-800 dark:text-gray-100">{{ is_string($value) ? $value : json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                </dd>
                            @endif
                        </div>
                    </dl>
                @endif
            </section>
        @endif
    </section>

    @if ($canChooseFields)
        <section aria-labelledby="published-view" class="mt-6 bg-white dark:bg-gray-800 rounded-xl shadow-sm p-5 sm:p-6">
            <h2 id="published-view" class="text-lg font-semibold text-gray-900 dark:text-gray-50">Published view</h2>
            <form wire:submit="savePublishedFields" class="mt-4 space-y-4" novalidate>
                <fieldset aria-describedby="published-fields-hint @error('publishedFields') published-fields-error @enderror">
                    <legend class="text-sm font-medium text-gray-700 dark:text-gray-200">Fields the published view shows</legend>
                    <p id="published-fields-hint" class="mt-1 text-sm text-gray-500 dark:text-gray-400">Anyone with the Published viewer role or higher sees these fields on published items. Hidden fields are never sent to their pages, searched or sorted on.</p>
                    <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-x-4">
                        @foreach ($fieldChoices as $key => $label)
                            <label class="flex items-center gap-2 min-h-11 text-sm text-gray-700 dark:text-gray-200">
                                <input type="checkbox" wire:model="publishedFields" value="{{ $key }}" @error('publishedFields') aria-invalid="true" @enderror class="w-5 h-5 rounded border-gray-300 dark:border-gray-600 text-brand-600 focus:ring-brand-500">
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    @error('publishedFields')
                        <p id="published-fields-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div class="flex justify-end">
                    <button type="submit" class="min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Save fields</button>
                </div>

                @include('livewire.settings-page-messages', ['control' => 'published-fields'])
            </form>
        </section>
    @endif

    <section aria-labelledby="update-check" class="mt-6 bg-white dark:bg-gray-800 rounded-xl shadow-sm p-5 sm:p-6">
        <div class="flex items-center justify-between gap-4">
            <h2 id="update-check" class="text-lg font-semibold text-gray-900 dark:text-gray-50">Check for updates daily</h2>
            <button type="button" wire:click="setUpdateCheck({{ $updateCheck ? 'false' : 'true' }})" role="switch" aria-checked="{{ $updateCheck ? 'true' : 'false' }}" aria-labelledby="update-check" aria-describedby="update-check-hint"
                class="inline-flex min-h-11 min-w-11 shrink-0 items-center rounded-full focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">
                <span @class(['relative inline-flex h-7 w-12 rounded-full transition-colors', 'bg-brand-600' => $updateCheck, 'bg-gray-300 dark:bg-gray-600' => ! $updateCheck])>
                    <span @class(['inline-block h-6 w-6 mt-0.5 rounded-full bg-white shadow transition-transform', 'translate-x-5.5' => $updateCheck, 'translate-x-0.5' => ! $updateCheck])></span>
                </span>
            </button>
        </div>
        @include('livewire.settings-page-messages', ['control' => 'update-check'])
        <p id="update-check-hint" class="mt-2 text-sm text-gray-600 dark:text-gray-300">Once a day the tracker asks pqc-tracker.com for the latest version and tells Admins when a newer one exists. The request sends nothing about this install. Turn it off and no request is made.</p>
    </section>
    @endif
</div>
