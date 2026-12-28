<div class="relative" x-data="{ menu: false, open: $wire.entangle('drawer') }" x-on:keydown.escape="menu = false"
    x-on:focus-in-account.window="$nextTick(() => document.querySelector($event.detail.selector)?.focus())">
    <button type="button" x-ref="menuButton" x-on:click="menu = ! menu" x-bind:aria-expanded="menu.toString()" aria-controls="user-menu"
        class="inline-flex items-center gap-1 min-h-11 px-2 rounded-md text-sm font-medium text-gray-700 hover:text-gray-900 dark:text-gray-200 dark:hover:text-gray-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">
        <svg class="w-5 h-5 shrink-0 sm:hidden" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 8a7 7 0 1 1 14 0H3Z" /></svg>
        <span class="sr-only">Account menu for </span><span class="max-w-40 truncate max-sm:sr-only">{{ $user->name }}</span>
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.17l3.71-3.94a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" /></svg>
    </button>

    <div id="user-menu" x-show="menu" x-cloak x-transition.opacity x-on:click.outside="menu = false"
        class="absolute right-0 mt-1 w-48 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-lg py-1 z-40">
        <button type="button" wire:click="open" x-on:click="menu = false"
            class="block w-full text-left min-h-11 px-4 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/60 focus-visible:outline-2 focus-visible:outline-brand-500">My account</button>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                class="block w-full text-left min-h-11 px-4 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/60 focus-visible:outline-2 focus-visible:outline-brand-500">Sign out</button>
        </form>
    </div>

    <x-drawer title="My account">
        @if ($refusal)
            <p id="account-refusal" tabindex="-1" class="mb-4 rounded-lg bg-red-500/10 px-3 py-2 text-sm text-red-600 dark:text-red-400 focus:outline-2 focus:outline-red-500" role="alert">{{ $refusal }}</p>
        @endif
        <div id="account-status" role="status">
            @if ($status)
                <p id="account-status-message" tabindex="-1" class="mb-4 rounded-lg bg-brand-50 dark:bg-brand-900/40 px-3 py-2 text-sm text-brand-800 dark:text-brand-100 focus:outline-2 focus:outline-brand-500">{{ $status }}</p>
            @endif
        </div>

        <dl class="space-y-3 text-sm">
            <div>
                <dt class="font-medium text-gray-500 dark:text-gray-400">Name</dt>
                <dd class="text-gray-900 dark:text-gray-100">{{ $user->name }}</dd>
            </div>
            <div>
                <dt class="font-medium text-gray-500 dark:text-gray-400">Email</dt>
                <dd class="text-gray-900 dark:text-gray-100 break-all">{{ $user->email }}</dd>
            </div>
            <div>
                <dt class="font-medium text-gray-500 dark:text-gray-400">Role</dt>
                <dd class="text-gray-900 dark:text-gray-100">{{ $user->role?->label() ?? 'No role' }}</dd>
            </div>
            <div>
                <dt class="font-medium text-gray-500 dark:text-gray-400">Sign-in methods</dt>
                <dd class="text-gray-900 dark:text-gray-100">{{ $user->signInMethods()?->label() ?? 'None' }}</dd>
            </div>
        </dl>

        @if ($user->external_id !== null || $microsoft)
            <section class="mt-8 pt-6 border-t border-gray-200 dark:border-gray-700">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-50 mb-2">{{ $label }}</h3>
                @if ($user->external_id !== null)
                    <p class="text-sm mb-2">Linked to {{ $user->identity_email ?? "a {$label} account" }}.</p>
                    @if ($onlyWayIn)
                        <p class="text-sm text-gray-500 dark:text-gray-400">The tracker signs in with {{ $label }} only, so it cannot be unlinked.</p>
                    @else
                        <x-confirm-button action="unlink" :message="'Unlink your '.$label.' account? It can no longer be used to sign in as you.'" :ask="! $askFirst" confirm="Unlink" id="account-unlink"
                            class="min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700/60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Unlink {{ $label }}</x-confirm-button>
                    @endif
                @else
                    <p class="text-sm mb-2">Link your {{ $label }} account to sign in with it as well.</p>
                    <form method="POST" action="{{ route('account.microsoft.link') }}" x-ref="linkForm" x-on:account-link-confirmed.window="$refs.linkForm.submit()">
                        @csrf
                        <button @if ($askFirst) type="button" wire:click="link" @else type="submit" @endif class="min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700/60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Link {{ $label }}</button>
                    </form>
                @endif
                @if ($confirming)
                    <form wire:submit="confirmPassword" class="mt-4 space-y-4 rounded-lg border border-gray-200 dark:border-gray-700 p-4" novalidate>
                        <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-50">Confirm it is you</h4>
                        <div>
                            <label for="account-confirmable-password" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Enter your password to {{ $confirming === 'link' ? 'link' : 'unlink' }} your {{ $label }} account.</label>
                            <input id="account-confirmable-password" type="password" wire:model="confirmable_password" autocomplete="current-password" required
                                @error('confirmable_password') aria-invalid="true" aria-describedby="account-confirmable-password-error" @enderror
                                class="block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40" />
                            @error('confirmable_password')
                                <p id="account-confirmable-password-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="submit" class="min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Confirm</button>
                            <button type="button" wire:click="cancelConfirm" class="min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700/60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Cancel</button>
                        </div>
                    </form>
                @endif
            </section>
        @endif
        @if ($user->password !== null)
            <section class="mt-8 pt-6 border-t border-gray-200 dark:border-gray-700">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-50 mb-2">Change password</h3>
                <form wire:submit="changePassword" class="space-y-4" novalidate>
                    <div>
                        <label for="account-current-password" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Current password</label>
                        <input id="account-current-password" type="password" wire:model="current_password" autocomplete="current-password" required
                            @error('current_password') aria-invalid="true" aria-describedby="account-current-password-error" @enderror
                            class="block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40" />
                        @error('current_password')
                            <p id="account-current-password-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="account-password" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">New password</label>
                        <input id="account-password" type="password" wire:model="password" autocomplete="new-password" required minlength="12"
                            aria-describedby="account-password-hint @error('password') account-password-error @enderror"
                            @error('password') aria-invalid="true" @enderror
                            class="block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40" />
                        <p id="account-password-hint" class="mt-1 text-sm text-gray-500 dark:text-gray-400">At least 12 characters.</p>
                        @error('password')
                            <p id="account-password-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="account-password-confirmation" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Confirm new password</label>
                        <input id="account-password-confirmation" type="password" wire:model="password_confirmation" autocomplete="new-password" required
                            @error('password_confirmation') aria-invalid="true" aria-describedby="account-password-confirmation-error" @enderror
                            class="block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40" />
                        @error('password_confirmation')
                            <p id="account-password-confirmation-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Change password</button>
                </form>
            </section>
        @endif
    </x-drawer>
</div>
