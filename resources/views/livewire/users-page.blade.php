<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-7xl mx-auto" x-data="{ open: $wire.entangle('drawer') }"
    x-on:focus-in-drawer.window="$nextTick(() => document.querySelector($event.detail.selector)?.focus())">
    <div class="sm:flex sm:items-center sm:justify-between gap-4 mb-8">
        <div class="flex min-w-0 items-center gap-1 mb-4 sm:mb-0">
            <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-gray-50 min-w-0">Users</h1>
            <x-help-button />
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <label for="users-search" class="sr-only">Search by name or email</label>
            <input id="users-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Search by name or email" autocomplete="off"
                class="block w-full sm:w-64 min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40" />
            @if ($canCreate)
                <button type="button" wire:click="create" class="min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Invite user</button>
            @endif
        </div>
    </div>

    <x-help-panel name="users" />

    <div id="users-status" role="status">
        @if ($status && ! $drawer)
            <p class="mb-4 rounded-lg bg-brand-50 dark:bg-brand-900/40 px-3 py-2 text-sm text-brand-800 dark:text-brand-100">{{ $status }}</p>
        @endif
    </div>

    <ul id="users-cards" class="sm:hidden space-y-3">
        @forelse ($users as $user)
            <li wire:key="user-card-{{ $user->id }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 py-3 text-sm">
                <button type="button" wire:click="edit({{ $user->id }})" class="text-left min-h-11 font-medium text-gray-900 dark:text-gray-100 hover:text-brand-600 dark:hover:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md">{{ $user->name }}</button>
                <p class="break-all text-gray-600 dark:text-gray-300">{{ $user->email }}</p>
                <p class="mt-2 flex flex-wrap items-center gap-2">
                    <span>{{ $user->role?->label() ?? 'No role' }}</span>
                    @if ($user->active && $user->awaitsInvite())
                        <span class="inline-flex rounded-full bg-amber-500/15 px-2.5 py-0.5 text-xs font-medium text-amber-700 dark:text-amber-300">Invited</span>
                    @elseif ($user->active)
                        <span class="inline-flex rounded-full bg-green-500/15 px-2.5 py-0.5 text-xs font-medium text-green-700 dark:text-green-400">Active</span>
                    @else
                        <span class="inline-flex rounded-full bg-gray-500/15 px-2.5 py-0.5 text-xs font-medium text-gray-700 dark:text-gray-300">Deactivated</span>
                    @endif
                </p>
                <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-2 text-gray-600 dark:text-gray-300">
                    <dt>Sign-in methods:</dt>
                    <dd>{{ $user->signInMethods()?->label() ?? 'None' }}</dd>
                    <dt>Last sign-in:</dt>
                    <dd>{{ $user->last_signed_in_at?->format('M j, Y g:i A') ?? 'Never' }}</dd>
                </dl>
            </li>
        @empty
            <li class="bg-white dark:bg-gray-800 rounded-xl shadow-sm px-4 py-10 text-center text-sm">No users match "{{ trim($search) }}".</li>
        @endforelse
    </ul>

    <div class="hidden sm:block bg-white dark:bg-gray-800 rounded-xl shadow-sm overflow-x-auto">
        <table class="table-auto w-full text-sm">
            <thead class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-900/40 border-b border-gray-200 dark:border-gray-700">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left">Name</th>
                    <th scope="col" class="px-4 py-3 text-left">Email</th>
                    <th scope="col" class="px-4 py-3 text-left">Sign-in methods</th>
                    <th scope="col" class="px-4 py-3 text-left">Role</th>
                    <th scope="col" class="px-4 py-3 text-left">Status</th>
                    <th scope="col" class="px-4 py-3 text-left">Last sign-in</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                @forelse ($users as $user)
                    <tr wire:key="user-{{ $user->id }}">
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-gray-100">
                            <button type="button" wire:click="edit({{ $user->id }})" class="text-left min-h-11 hover:text-brand-600 dark:hover:text-brand-400 hover:underline focus-visible:outline-2 focus-visible:outline-brand-500 rounded-md">{{ $user->name }}</button>
                        </td>
                        <td class="px-4 py-3">{{ $user->email }}</td>
                        <td class="px-4 py-3">{{ $user->signInMethods()?->label() ?? 'None' }}</td>
                        <td class="px-4 py-3">{{ $user->role?->label() ?? 'No role' }}</td>
                        <td class="px-4 py-3">
                            @if ($user->active && $user->awaitsInvite())
                                <span class="inline-flex rounded-full bg-amber-500/15 px-2.5 py-0.5 text-xs font-medium text-amber-700 dark:text-amber-300">Invited</span>
                            @elseif ($user->active)
                                <span class="inline-flex rounded-full bg-green-500/15 px-2.5 py-0.5 text-xs font-medium text-green-700 dark:text-green-400">Active</span>
                            @else
                                <span class="inline-flex rounded-full bg-gray-500/15 px-2.5 py-0.5 text-xs font-medium text-gray-700 dark:text-gray-300">Deactivated</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $user->last_signed_in_at?->format('M j, Y g:i A') ?? 'Never' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center">No users match "{{ trim($search) }}".</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-drawer :title="$editing === null ? 'Invite user' : 'Edit '.($selected?->name ?? 'user')">
        @if ($refusal)
            <p id="user-refusal" tabindex="-1" class="mb-4 rounded-lg bg-red-500/10 px-3 py-2 text-sm text-red-600 dark:text-red-400 focus:outline-2 focus:outline-red-500" role="alert">{{ $refusal }}</p>
        @endif
        <div id="drawer-status" role="status">
            @if ($status && $drawer)
                <p class="mb-4 rounded-lg bg-brand-50 dark:bg-brand-900/40 px-3 py-2 text-sm text-brand-800 dark:text-brand-100">{{ $status }}</p>
            @endif
        </div>

        <form wire:submit="save" class="space-y-4" novalidate>
            <div>
                <label for="user-name" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Name</label>
                <input id="user-name" type="text" wire:model="name" autocomplete="off" required
                    @error('name') aria-invalid="true" aria-describedby="user-name-error" @enderror
                    class="block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40" />
                @error('name')
                    <p id="user-name-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="user-email" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Email</label>
                <input id="user-email" type="email" wire:model="email" autocomplete="off" required
                    @error('email') aria-invalid="true" aria-describedby="user-email-error" @enderror
                    class="block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40" />
                @error('email')
                    <p id="user-email-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="user-role" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Role</label>
                <select id="user-role" wire:model="role" required
                    @error('role') aria-invalid="true" aria-describedby="user-role-error" @enderror
                    class="block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40">
                    <option value="">Choose a role</option>
                    @foreach ($roles as $option)
                        <option value="{{ $option->value }}">{{ $option->label() }}</option>
                    @endforeach
                </select>
                @error('role')
                    <p id="user-role-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            @if ($editing === null)
                <p class="text-sm text-gray-500 dark:text-gray-400">They get an email with a link to set their password.</p>
            @endif

            <button type="submit" class="w-full min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">
                {{ $editing === null ? 'Send invite' : 'Save' }}
            </button>
        </form>

        @if ($selected)
            <div class="mt-8 pt-6 border-t border-gray-200 dark:border-gray-700 space-y-6">
                @if ($selected->active && $selected->awaitsInvite())
                    <section>
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-50 mb-2">Invitation</h3>
                        <p class="text-sm mb-2">They have not set a password or signed in yet.</p>
                        <button type="button" wire:click="resendInvite" wire:loading.attr="disabled"
                            class="min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700/60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Resend invite</button>
                    </section>
                @endif

                <section>
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-50 mb-2">Password</h3>
                    <div id="password-status" role="status">
                        @if ($temporaryPassword)
                            <div class="mb-3 rounded-lg bg-amber-500/10 px-3 py-2 text-sm text-gray-800 dark:text-gray-100">
                                <p>Temporary password, shown only now: <code id="temporary-password" tabindex="-1" class="font-mono font-semibold select-all focus:outline-2 focus:outline-brand-500">{{ $temporaryPassword }}</code></p>
                                <p class="mt-1">They choose a new one when they sign in.</p>
                            </div>
                        @endif
                    </div>
                    <x-confirm-button action="resetPassword" :message="'Reset the password for '.$selected->email.'? Their sessions end and they sign in with a temporary password.'" confirm="Reset password" id="user-reset-password"
                        class="min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700/60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Reset password</x-confirm-button>
                </section>

                @if ($selected->external_id !== null)
                    <section>
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-50 mb-2">Microsoft</h3>
                        <p class="text-sm mb-2">Linked to {{ $selected->identity_email ?? 'a Microsoft account' }}.</p>
                        <x-confirm-button action="unlink" :message="'Unlink the Microsoft account from '.$selected->email.'? It can no longer be used to sign in as them.'" confirm="Unlink" class="min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700/60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Unlink Microsoft</x-confirm-button>
                    </section>
                @endif

                <section>
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-50 mb-2">Access</h3>
                    {{-- One button for both, so focus stays on it when the state flips. --}}
                    <x-confirm-button :action="$selected->active ? 'deactivate' : 'reactivate'" :message="'Deactivate '.$selected->email.'? Their sessions end at once.'" :ask="$selected->active" confirm="Deactivate" id="user-access-toggle" wire:key="user-access-toggle"
                        @class(['min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 px-4 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700/60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500', 'text-red-600 dark:text-red-400' => $selected->active])>{{ $selected->active ? 'Deactivate' : 'Reactivate' }}</x-confirm-button>
                </section>
            </div>
        @endif
    </x-drawer>
</div>
