<?php

namespace App\Http\Middleware;

use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\Actor\Channel;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuses the request with a 403 unless the signed in user holds the named permission.
 */
class RequirePermission
{
    public function __construct(private Permission $permission) {}

    public function handle(Request $request, Closure $next, string $ability): Response
    {
        $user = $request->user();

        abort_unless($user !== null && $this->permission->allows(Actor::user($user, Channel::Web), $ability), 403, 'Not allowed.');

        return $next($request);
    }
}
