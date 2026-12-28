<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\RecordRefusedSignIn;
use App\Actions\Auth\SignInWithMicrosoft;
use App\Actions\Users\LinkMicrosoft;
use App\Auth\Oidc\OidcDebug;
use App\Auth\Oidc\OidcFlow;
use App\Auth\StepUp;
use App\Exceptions\SignInRefused;
use App\Http\Controllers\Controller;
use App\Models\OidcSettings;
use App\Models\User;
use App\Support\Actor\ResolveActor;
use App\Support\Navigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Microsoft sign-in and linking: sends the browser to the provider, and takes it back on the callback.
 */
class OidcController extends Controller
{
    use StartsSession;

    public const LINKED = 'Linked. You can sign in with your provider as well as your current ways.';

    /**
     * Starts a sign-in and sends the browser to the provider.
     */
    public function start(OidcFlow $flow): RedirectResponse
    {
        try {
            return redirect()->away($flow->begin(OidcFlow::SIGN_IN));
        } catch (SignInRefused $e) {
            return redirect()->route('login')->withErrors(['email' => $e->getMessage()]);
        }
    }

    /**
     * Starts linking the signed in user's Microsoft account and sends the browser to the provider. Once sign-in is
     * configured, a person with a password who has not confirmed it recently goes back to My account to confirm it.
     */
    public function link(Request $request, OidcFlow $flow): RedirectResponse
    {
        if (OidcSettings::signInConfigured() && StepUp::needed($request->user())) {
            return $this->toAccount($request->user(), ['account_confirm' => 'link']);
        }

        try {
            return redirect()->away($flow->begin(OidcFlow::LINK, $request->user()));
        } catch (SignInRefused $e) {
            return $this->toAccount($request->user(), ['account_refusal' => $e->getMessage()]);
        }
    }

    /**
     * Finishes the flow this browser started. A link links the user who started it and opens My account with the
     * outcome. A sign-in signs the user in, or returns to the sign-in box with the reason it was refused; someone
     * already signed in goes home.
     */
    public function callback(Request $request, OidcFlow $flow, SignInWithMicrosoft $signIn, LinkMicrosoft $link, RecordRefusedSignIn $recordRefusal, ResolveActor $resolve, OidcDebug $debug): RedirectResponse
    {
        $current = $request->user();
        $actor = $resolve->current();
        try {
            $result = $flow->finish();
            if (! in_array($result['purpose'], [OidcFlow::SIGN_IN, OidcFlow::LINK], true)) {
                throw new SignInRefused('state', OidcFlow::FAILED);
            }
        } catch (SignInRefused $e) {
            $recordRefusal->handle($actor, $e->reason, null, $current, OidcSettings::current()?->label() ?? 'Microsoft');
            $debug->record($actor, $e->getMessage(), $e->reason);

            return $this->refused($current, $e);
        }

        if ($result['purpose'] === OidcFlow::LINK) {
            $debug->verdict('not checked: linking a signed in account');
            try {
                $link->handle($actor, $result['user'], $result['claims']);
            } catch (SignInRefused $e) {
                $debug->record($actor, $e->getMessage(), $e->reason);

                return $this->refused($current, $e);
            }
            $debug->record($actor, self::LINKED);

            return $this->toAccount($current, ['account_status' => self::LINKED]);
        }

        if ($current !== null) {
            return redirect()->route('home');
        }

        try {
            $user = $signIn->handle($actor, $result['claims']);
        } catch (SignInRefused $e) {
            $debug->record($actor, $e->getMessage(), $e->reason);

            return redirect()->route('login')->withErrors(['email' => $e->getMessage()]);
        }
        $debug->record($actor, 'Signed in.');

        return $this->startSession($request, $user);
    }

    /**
     * Shows a refusal in My account to someone signed in, else on the sign-in box.
     */
    private function refused(?User $current, SignInRefused $e): RedirectResponse
    {
        return $current !== null
            ? $this->toAccount($current, ['account_refusal' => $e->getMessage()])
            : redirect()->route('login')->withErrors(['email' => $e->getMessage()]);
    }

    /**
     * Sends the user to their role's first section with My account open on the message given.
     *
     * @param  array<string, string>  $message
     */
    private function toAccount(User $user, array $message): RedirectResponse
    {
        $home = Navigation::home($user);

        return redirect()->route($home === null ? 'home' : $home['route'])->with($message);
    }
}
