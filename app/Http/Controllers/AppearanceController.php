<?php

namespace App\Http\Controllers;

use App\Actions\Profile\ChangeTheme;
use App\Enums\Theme;
use App\Support\Actor\ResolveActor;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Saves the signed in person's theme from the theme switcher.
 */
class AppearanceController extends Controller
{
    public function __invoke(Request $request, ChangeTheme $change, ResolveActor $resolve): Response
    {
        $theme = Theme::from($request->validate(['theme' => ['required', Rule::enum(Theme::class)]])['theme']);

        $change->handle($resolve->current(), $theme);

        return response()->noContent();
    }
}
