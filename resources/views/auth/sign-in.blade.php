<x-layouts.guest title="Sign in">
    <h1 class="text-xl font-semibold text-center text-gray-900 dark:text-gray-50 mb-4">Sign in</h1>

    @if (session('status'))
        <p class="mb-4 rounded-lg bg-brand-50 dark:bg-brand-900/40 px-3 py-2 text-sm text-brand-800 dark:text-brand-100" role="status">{{ session('status') }}</p>
    @endif

    @if ($notSetUp)
        <p class="text-sm text-center">Sign-in is not set up yet.</p>
        <p class="mt-2 text-sm text-center">
            On the server, run <code class="font-mono text-gray-900 dark:text-gray-100">php artisan tracker:sso</code> to set up Microsoft sign-in,
            or <code class="font-mono text-gray-900 dark:text-gray-100">php artisan tracker:user</code> to create a local user.
        </p>
    @else
        <div class="space-y-4">
            @error('email')
                <p id="sign-in-error" class="rounded-lg bg-red-500/10 px-3 py-2 text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>
            @enderror

            @if ($microsoft !== null)
                <a href="{{ route('login.oidc') }}" class="flex w-full min-h-11 items-center justify-center rounded-lg bg-gray-900 hover:bg-gray-800 dark:bg-gray-100 dark:hover:bg-white px-4 text-sm font-semibold text-gray-100 dark:text-gray-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">Sign in with {{ $microsoft }}</a>
            @endif

            @if ($passwordOff)
                @error('email')
                @else
                    <p class="text-sm text-center">Password sign-in is turned off.</p>
                @enderror
            @else
                @if ($microsoft !== null)
                    <div class="flex items-center gap-3 text-xs uppercase text-gray-500 dark:text-gray-400">
                        <span class="h-px flex-1 bg-gray-200 dark:bg-gray-700"></span><span>or</span><span class="h-px flex-1 bg-gray-200 dark:bg-gray-700"></span>
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" class="space-y-4" novalidate>
                    @csrf

                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus
                            @error('email') aria-invalid="true" aria-describedby="sign-in-error" @enderror
                            class="block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40" />
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Password</label>
                        <input id="password" name="password" type="password" autocomplete="current-password" required
                            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                            class="block w-full min-h-11 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 px-3 text-base sm:text-sm text-gray-900 dark:text-gray-100 focus:border-brand-500 focus:outline-2 focus:outline-brand-500/40" />
                        @error('password')
                            <p id="password-error" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="w-full min-h-11 rounded-lg bg-brand-600 hover:bg-brand-700 px-4 text-sm font-semibold text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500">
                        Sign in
                    </button>
                </form>
            @endif
        </div>
    @endif
</x-layouts.guest>
