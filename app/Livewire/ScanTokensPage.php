<?php

namespace App\Livewire;

use App\Actions\Tokens\CreateScanToken;
use App\Actions\Tokens\RevokeScanToken;
use App\Models\User;
use App\Queries\Tokens\FindScanToken;
use App\Queries\Tokens\ListScanTokens;
use App\Support\Actor\Actor;
use App\Support\Actor\Channel;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * The Admin Scan tokens page: a form to make a named token, whose secret shows once, and every token with its maker,
 * expiry, last use and state, each live one with a button to revoke it.
 */
class ScanTokensPage extends Component
{
    public string $name = '';

    /** The expiry date as Y-m-d; blank for twelve months from now. */
    public string $expiresOn = '';

    /** What the last change did, for the page's status line. */
    public ?string $status = null;

    /**
     * The new token's secret, shown in this response only: it is never public, so it never reaches the component's
     * state in the browser.
     */
    protected ?string $secret = null;

    public function mount(): void
    {
        $this->actor();
    }

    public function create(): void
    {
        $this->status = null;

        try {
            $issued = app(CreateScanToken::class)->handle($this->actor(), ['name' => $this->name, 'expires_on' => $this->expiresOn]);
        } catch (ValidationException $e) {
            $this->dispatch('focus-element', selector: '[aria-invalid="true"]');

            throw ValidationException::withMessages(['expiresOn' => $e->errors()['expires_on'] ?? [], 'name' => $e->errors()['name'] ?? []]);
        }

        $this->reset('name', 'expiresOn');
        $this->secret = $issued->secret;
        $this->status = "Created {$issued->token->name}.";
        $this->dispatch('focus-element', selector: '#scan-token-copy');
    }

    public function revoke(int $id): void
    {
        $actor = $this->actor();
        $token = app(FindScanToken::class)->handle($actor, $id);

        app(RevokeScanToken::class)->handle($actor, $token);
        $this->status = "Revoked {$token->name}.";
        $this->dispatch('focus-element', selector: '#scan-tokens-status');
    }

    public function render(): View
    {
        return view('livewire.scan-tokens-page', [
            'tokens' => app(ListScanTokens::class)->handle($this->actor()),
            'secret' => $this->secret,
            'defaultExpiry' => now()->addYear()->format('M j, Y'),
        ]);
    }

    /**
     * The signed in person as the Actor for this request. A signed out visitor gets a 403, so a request that outlives
     * its sign-in never acts as the system.
     */
    private function actor(): Actor
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403, 'Not allowed.');

        return Actor::user($user, Channel::Web);
    }
}
