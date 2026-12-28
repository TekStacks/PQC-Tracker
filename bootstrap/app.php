<?php

use App\Exceptions\ActionRefused;
use App\Http\Middleware\EndSession;
use App\Http\Middleware\RecordScanTokenUse;
use App\Http\Middleware\RequirePasswordChange;
use App\Http\Middleware\RequirePermission;
use App\Http\Middleware\SendSecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Apache terminates TLS in dev and Caddy in production; trust their forwarded headers from private networks.
        $middleware->trustProxies(at: ['127.0.0.1', '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16']);

        $middleware->prepend(SendSecurityHeaders::class);

        $middleware->api(append: [RecordScanTokenUse::class]);

        // A mail client's one click unsubscribe posts with no CSRF token; its token is what authorizes it.
        $middleware->preventRequestForgery(except: ['digest/unsubscribe/*']);

        $middleware->alias([
            'permission' => RequirePermission::class,
            'session.limits' => EndSession::class,
            'password.changed' => RequirePasswordChange::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // A refusal an adapter does not show itself is a conflict carrying the message written for the person.
        $exceptions->map(ActionRefused::class, fn (ActionRefused $e) => new HttpException(409, $e->getMessage(), $e));
    })->create();
