<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends HSTS, frame refusal, no MIME sniffing, a same-origin referrer policy and a content security policy on every
 * response. Each request gets a fresh script nonce, which every inline script tag must carry.
 */
class SendSecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $response->headers->add([
            'Strict-Transport-Security' => 'max-age=31536000; includeSubDomains',
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'same-origin',
            'Content-Security-Policy' => $this->policy($nonce),
        ]);

        return $response;
    }

    /**
     * Everything loads from the tracker itself. Alpine evaluates its expressions, so scripts need unsafe-eval; style
     * attributes from Alpine and Filament need inline styles. Forms are left open because linking a Microsoft account
     * posts a form that redirects to the identity provider.
     */
    private function policy(string $nonce): string
    {
        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}' 'unsafe-eval'",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data:",
            "font-src 'self'",
            "connect-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "frame-ancestors 'none'",
        ]);
    }
}
