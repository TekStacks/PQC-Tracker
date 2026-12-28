{{-- Tells an Admin a newer PQC Tracker release exists, linked to its release notes. --}}
@php($user = auth()->user())
@php($latest = $user instanceof App\Models\User ? app(App\Queries\Settings\ShowUpdateNotice::class)->handle(App\Support\Actor\Actor::user($user, App\Support\Actor\Channel::Web)) : null)

@if ($latest)
    <div id="update-notice" role="status" class="px-4 sm:px-6 lg:px-8 pt-4">
        <p class="rounded-lg bg-brand-50 dark:bg-brand-900/40 px-3 py-2 text-sm text-brand-800 dark:text-brand-100">
            PQC Tracker {{ $latest }} is available.
            <a href="{{ App\Support\AppVersion::RELEASES_URL.'v'.$latest }}" target="_blank" rel="noopener noreferrer" class="font-semibold underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500 rounded-sm">See what is new</a>
        </p>
    </div>
@endif
