<?php

namespace App\Http\Controllers;

use App\Support\Logo;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves one slot's own logo as a PNG, signed in or not, since the sign-in page, the favicon and mail show it. A slot
 * with no logo is not found.
 */
class LogoController extends Controller
{
    public function __invoke(string $slot): StreamedResponse
    {
        $path = Logo::path($slot);
        abort_if($path === null, 404);

        return Storage::disk('local')->response($path, null, [
            'Content-Type' => 'image/png',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
