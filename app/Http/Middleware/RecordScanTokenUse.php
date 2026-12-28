<?php

namespace App\Http\Middleware;

use App\Actions\Tokens\RecordScanTokenUse as RecordUse;
use App\Support\Actor\ActorKind;
use App\Support\Actor\ResolveActor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records when a scan token was last used, once its request has been handled.
 */
class RecordScanTokenUse
{
    public function __construct(private ResolveActor $resolve, private RecordUse $record) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->bearerToken() !== null && $request->user('api') !== null) {
            $actor = $this->resolve->current();

            if ($actor->kind === ActorKind::Token) {
                $this->record->handle($actor);
            }
        }

        return $response;
    }
}
