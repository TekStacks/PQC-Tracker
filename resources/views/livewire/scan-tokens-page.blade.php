<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-7xl mx-auto"
    x-on:focus-element.window="$nextTick(() => document.querySelector($event.detail.selector)?.focus())">
    <div class="flex min-w-0 items-center gap-1 mb-2">
        <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-gray-50 min-w-0">Scan tokens</h1>
        <x-help-button />
    </div>

    <x-help-panel name="scan-tokens" />
    <p class="text-sm text-gray-600 dark:text-gray-300 mb-8">Each scan machine posts its findings with its own token. A token can only post findings, keeps working when the Admin who made it leaves, and stops at once when revoked.</p>

    <section class="bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 py-5 sm:px-6 mb-8" aria-labelledby="new-token-heading">
        <h2 id="new-token-heading" class="text-base font-semibold text-gray-900 dark:text-gray-50 mb-4">New token</h2>

        <form wire:submit="create" class="grid gap-4 sm:grid-cols-[1fr_auto_auto] sm:items-start" novalidate>
            <div>
                <label for="token-name" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Name</label>
                <input id="token-name" type="text" wire:model="name" autocomplete="off" required maxlength="100" placeholder="WSL scan box"
                    @error('name') aria-invalid="true" aria-describedby="token-name-error" @enderror
                    class="block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40" />
                @error('name')
                    <p id="token-name-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="token-expires-on" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Expires on</label>
                <input id="token-expires-on" type="date" wire:model="expiresOn"
                    aria-describedby="token-expires-on-hint @error('expiresOn') token-expires-on-error @enderror"
                    @error('expiresOn') aria-invalid="true" @enderror
                    class="block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40" />
                <p id="token-expires-on-hint" class="mt-1 text-sm text-gray-500 dark:text-gray-400">Blank for {{ $defaultExpiry }}.</p>
                @error('expiresOn')
                    <p id="token-expires-on-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:pt-6">
                <button type="submit" class="w-full sm:w-auto min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Create token</button>
            </div>
        </form>
    </section>

    <div id="scan-tokens-status" tabindex="-1" role="status" class="focus:outline-2 focus:outline-brand-500 rounded-lg">
        @if ($status)
            <p class="mb-4 rounded-lg bg-brand-50 dark:bg-brand-900/40 px-3 py-2 text-sm text-brand-800 dark:text-brand-100">{{ $status }}</p>
        @endif
        @if ($secret)
            <p class="mb-2 text-sm font-medium text-gray-800 dark:text-gray-100">Copy the token now. It is shown only this once and cannot be read back.</p>
        @endif
        <p id="scan-token-copied" class="mb-2 text-sm text-brand-800 dark:text-brand-100 empty:hidden"></p>
    </div>
    @if ($secret)
        <div class="mb-6 rounded-lg bg-amber-500/10 px-3 py-3 text-sm text-gray-800 dark:text-gray-100">
            <p id="scan-token-secret-label" class="font-medium">Scan token</p>
            <code id="scan-token-secret" aria-labelledby="scan-token-secret-label" class="mt-2 block break-all font-mono text-xs select-all">{{ $secret }}</code>
            <button id="scan-token-copy" type="button"
                x-data="{
                    copy() {
                        const secret = document.getElementById('scan-token-secret');
                        const said = (text) => document.getElementById('scan-token-copied').textContent = text;
                        navigator.clipboard.writeText(secret.textContent.trim())
                            .then(() => said('Copied.'))
                            .catch(() => { window.getSelection().selectAllChildren(secret); said('Selected. Copy it now.'); });
                    },
                }"
                x-on:click="copy()"
                class="mt-3 w-full sm:w-auto min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Copy token</button>
        </div>
    @endif

    <ul id="scan-tokens-cards" class="sm:hidden space-y-3">
        @forelse ($tokens as $token)
            <li wire:key="scan-token-card-{{ $token->id }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 py-3 text-sm">
                <p class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-medium text-gray-900 dark:text-gray-100 break-words min-w-0">{{ $token->name }}</span>
                    @include('livewire.scan-tokens.state', ['token' => $token])
                </p>
                <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-2 text-gray-600 dark:text-gray-300">
                    <dt>Made by:</dt>
                    <dd>{{ $token->maker?->name ?? 'Unknown' }}</dd>
                    <dt>Expires:</dt>
                    <dd>{{ $token->expires_at->format('M j, Y') }}</dd>
                    <dt>Last used:</dt>
                    <dd>{{ $token->last_used_at?->format('M j, Y g:i A') ?? 'Never' }}</dd>
                </dl>
                @unless ($token->isRevoked())
                    <x-confirm-button action="revoke" :message="'Revoke '.$token->name.'? Scans using it stop at once.'" :params="[$token->id]" confirm="Revoke" class="mt-3 min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium text-red-600 dark:text-red-400 hover:bg-gray-50 dark:hover:bg-gray-700/60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Revoke<span class="sr-only"> {{ $token->name }}</span></x-confirm-button>
                @endunless
            </li>
        @empty
            <li class="bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 py-10 text-center text-sm">No scan tokens yet.</li>
        @endforelse
    </ul>

    <div class="hidden sm:block bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-x-auto">
        <table class="table-auto w-full text-sm">
            <thead class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-900/40 border-b border-gray-200 dark:border-gray-700">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left">Name</th>
                    <th scope="col" class="px-4 py-3 text-left">Made by</th>
                    <th scope="col" class="px-4 py-3 text-left">Expires</th>
                    <th scope="col" class="px-4 py-3 text-left">Last used</th>
                    <th scope="col" class="px-4 py-3 text-left">Status</th>
                    <th scope="col" class="px-4 py-3 text-right"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                @forelse ($tokens as $token)
                    <tr wire:key="scan-token-{{ $token->id }}">
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-gray-100">{{ $token->name }}</td>
                        <td class="px-4 py-3">{{ $token->maker?->name ?? 'Unknown' }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $token->expires_at->format('M j, Y') }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $token->last_used_at?->format('M j, Y g:i A') ?? 'Never' }}</td>
                        <td class="px-4 py-3">@include('livewire.scan-tokens.state', ['token' => $token])</td>
                        <td class="px-4 py-3 text-right">
                            @unless ($token->isRevoked())
                                <x-confirm-button action="revoke" :message="'Revoke '.$token->name.'? Scans using it stop at once.'" :params="[$token->id]" confirm="Revoke" class="min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium text-red-600 dark:text-red-400 hover:bg-gray-50 dark:hover:bg-gray-700/60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Revoke<span class="sr-only"> {{ $token->name }}</span></x-confirm-button>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center">No scan tokens yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
