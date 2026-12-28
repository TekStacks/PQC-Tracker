<?php

namespace App\Livewire;

use App\Actions\Users\ChangeOwnPassword;
use App\Actions\Users\ConfirmPassword;
use App\Actions\Users\UnlinkMicrosoft;
use App\Auth\StepUp;
use App\Exceptions\ActionRefused;
use App\Models\OidcSettings;
use App\Models\User;
use App\Support\Actor\Actor;
use App\Support\Actor\Channel;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * The user menu in the header, with the My account drawer: how the signed in person is signed in.
 */
class MyAccount extends Component
{
    /** Whether the drawer is open. */
    public bool $drawer = false;

    /** What the last change did or why it was refused, for the drawer's status line. */
    public ?string $status = null;

    public ?string $refusal = null;

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    /** The change waiting on "Confirm it is you": link or unlink, or null when nothing is waiting. */
    public ?string $confirming = null;

    public string $confirmable_password = '';

    /**
     * Opens the drawer on the outcome of a link the browser just came back from.
     */
    public function mount(): void
    {
        $this->user();
        $this->status = session('account_status');
        $this->refusal = session('account_refusal');
        $this->confirming = session('account_confirm') === 'link' ? 'link' : null;
        $this->drawer = $this->status !== null || $this->refusal !== null || $this->confirming !== null;
    }

    public function open(): void
    {
        $this->user();
        $this->drawer = true;
    }

    /**
     * Sends the browser on to the provider, once a person with a password has confirmed it.
     */
    public function link(): void
    {
        $user = $this->user();
        $this->status = null;
        $this->refusal = null;

        if (StepUp::needed($user)) {
            $this->ask('link');

            return;
        }

        $this->dispatch('account-link-confirmed');
    }

    /**
     * Unlinks the person's Microsoft account, once a person with a password has confirmed it.
     */
    public function unlink(): void
    {
        $user = $this->user();
        $this->status = null;
        $this->refusal = null;

        if (! OidcSettings::current()?->only_way_in && StepUp::needed($user)) {
            $this->ask('unlink');

            return;
        }

        try {
            app(UnlinkMicrosoft::class)->handle(Actor::user($user, Channel::Web), $user);
            $this->status = 'Unlinked the Microsoft account.';
            $this->focus('#account-status-message');
        } catch (ActionRefused $e) {
            $this->refusal = $e->getMessage();
            $this->focus('#account-refusal');
        }
    }

    /**
     * Checks the password for "Confirm it is you", then makes the change that was waiting on it.
     *
     * @throws ValidationException
     */
    public function confirmPassword(): void
    {
        $user = $this->user();
        $waiting = $this->confirming;

        try {
            app(ConfirmPassword::class)->handle(Actor::user($user, Channel::Web), $this->confirmable_password);
        } catch (ValidationException $e) {
            $this->focus('[aria-invalid="true"]');

            throw $e;
        }

        $this->cancelConfirm();
        match ($waiting) {
            'link' => $this->link(),
            'unlink' => $this->unlink(),
            default => null,
        };
    }

    public function cancelConfirm(): void
    {
        $this->reset('confirming', 'confirmable_password');
        $this->resetErrorBag('confirmable_password');
    }

    /**
     * Opens "Confirm it is you" for the change given.
     */
    private function ask(string $change): void
    {
        $this->confirming = $change;
        $this->confirmable_password = '';
        $this->focus('#account-confirmable-password');
    }

    /**
     * Sets a new password after checking the current one.
     *
     * @throws ValidationException
     */
    public function changePassword(): void
    {
        $user = $this->user();
        $this->status = null;
        $this->refusal = null;

        try {
            $this->validate(['password' => ['required', 'string', 'confirmed']], [
                'password.required' => 'Enter a password.',
                'password.confirmed' => 'The two passwords do not match.',
            ]);
            app(ChangeOwnPassword::class)->handle(Actor::user($user, Channel::Web), $this->password, $this->current_password);
        } catch (ValidationException $e) {
            $this->focus('[aria-invalid="true"]');

            throw $e;
        }

        $this->reset('current_password', 'password', 'password_confirmation');
        $this->status = 'Changed your password.';
        $this->focus('#account-status-message');
    }

    /**
     * Asks the drawer to move focus to the element the selector names once this response is on the page.
     */
    private function focus(string $selector): void
    {
        $this->dispatch('focus-in-account', selector: $selector);
    }

    public function render(): View
    {
        $settings = OidcSettings::current();

        $user = $this->user();

        return view('livewire.my-account', [
            'user' => $user,
            'askFirst' => StepUp::needed($user),
            'microsoft' => OidcSettings::signInConfigured(),
            'onlyWayIn' => (bool) $settings?->only_way_in,
            'label' => $settings?->label() ?? 'Microsoft',
        ]);
    }

    /**
     * The signed in person. Anyone else gets a 403, so a request that outlives its sign-in never acts.
     */
    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403, 'Not allowed.');

        return $user;
    }
}
