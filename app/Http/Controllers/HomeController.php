<?php

namespace App\Http\Controllers;

use App\Support\Navigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Sends the signed in user to the first section their role may open, or refuses them when there is none.
 */
class HomeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $home = Navigation::home($request->user());

        abort_if($home === null, 403, 'Not allowed.');

        return redirect()->route($home['route']);
    }
}
