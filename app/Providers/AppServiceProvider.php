<?php

namespace App\Providers;

use App\Http\Middleware\EndSession;
use App\Http\Middleware\RequirePasswordChange;
use App\Http\Middleware\RequirePermission;
use App\Models\ScanToken;
use App\Support\Abilities\AbilityRegistry;
use App\Support\Actor\Channel;
use App\Support\Actor\ResolveActor;
use App\Support\AppVersion;
use App\Support\Audit\AuditNet;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Scan tokens are issued in the browser, so none of Passport's OAuth endpoints are served.
        Passport::ignoreRoutes();

        $this->app->singleton(AbilityRegistry::class, fn (): AbilityRegistry => tap(new AbilityRegistry)->register(
            'dashboard.view', 'items.view', 'review_queue.view', 'vendors.view', 'published.view', 'audit.view',
            'users.view', 'users.create', 'users.update', 'settings.view', 'settings.update',
            'items.edit', 'vendors.edit', 'inventory.import', 'inventory.export', 'scan_tokens.manage', 'findings.review',
            'items.publish', 'published_fields.update', 'stakeholders.view', 'stakeholders.edit',
            'questionnaires.view', 'questionnaires.edit', 'digests.test_send',
        ));

        $this->app->singleton(AppVersion::class, fn (): AppVersion => AppVersion::fromFile(base_path('VERSION')));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(AuditNet::EVENTS, [AuditNet::class, 'handle']);

        Passport::tokensCan([ScanToken::SCOPE => 'Create findings']);

        // A bearer token resolves only to a scan token that is neither revoked nor expired.
        Auth::provider('scan_tokens', fn ($app): EloquentUserProvider => (new EloquentUserProvider($app['hash'], ScanToken::class))
            ->withQuery(fn (Builder $query) => $query->whereNull('revoked_at')->where('expires_at', '>', now())));

        // Each scan token has its own allowance of posts a minute.
        RateLimiter::for('findings', fn (Request $request): Limit => Limit::perMinute((int) config('findings.per_minute'))
            ->by('scan-token:'.$request->user('api')?->getAuthIdentifier()));

        // A component's later requests pass the session limits, the password change and the permission its page did.
        Livewire::addPersistentMiddleware([EndSession::class, RequirePasswordChange::class, RequirePermission::class]);

        // Code running in a worker or a scheduled task acts on that channel.
        Event::listen(JobProcessing::class, fn () => ResolveActor::within(Channel::Queue));
        Event::listen([JobProcessed::class, JobExceptionOccurred::class], fn () => ResolveActor::within(null));
        Event::listen(ScheduledTaskStarting::class, fn () => ResolveActor::within(Channel::Scheduler));
        Event::listen([ScheduledTaskFinished::class, ScheduledTaskFailed::class], fn () => ResolveActor::within(null));
    }
}
