<x-layouts.guest title="Set your password">
    <h1 class="text-xl font-semibold text-center text-gray-900 dark:text-gray-50 mb-2">Set your password</h1>
    <p class="text-sm text-center mb-4 break-words">For {{ $user->email }}. At least 12 characters.</p>

    @if ($microsoft !== null)
        <a href="{{ route('login.oidc') }}" class="flex w-full min-h-11 items-center justify-center rounded-lg bg-gray-900 hover:bg-gray-800 dark:bg-gray-100 dark:hover:bg-white px-4 text-sm font-semibold text-gray-100 dark:text-gray-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Sign in with {{ $microsoft }}</a>
        <p class="my-4 text-sm text-center">No password needed. Or set one instead:</p>
    @endif

    <form method="POST" action="{{ route('invite.show', ['user' => $user->id, 'token' => $token]) }}" class="space-y-4" novalidate>
        @csrf

        <div>
            <label for="password" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Password</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required autofocus
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                class="block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40" />
            @error('password')
                <p id="password-error" class="mt-1 text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Type it again</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required
                class="block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40" />
        </div>

        <button type="submit" class="w-full min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">
            Set password
        </button>
    </form>
</x-layouts.guest>
