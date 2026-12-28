<?php

namespace App\Livewire;

use App\Actions\Users\DeactivateUser;
use App\Actions\Users\InviteUser;
use App\Actions\Users\ReactivateUser;
use App\Actions\Users\ResendInvite;
use App\Actions\Users\ResetPassword;
use App\Actions\Users\UnlinkMicrosoft;
use App\Actions\Users\UpdateUser;
use App\Enums\Role;
use App\Exceptions\ActionRefused;
use App\Models\User;
use App\Queries\Users\FindUser;
use App\Queries\Users\ListUsers;
use App\Support\Abilities\Permission;
use App\Support\Actor\Actor;
use App\Support\Actor\Channel;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * The Admin Users page: everyone with access, searchable by name or email, with a drawer to invite a user or to manage
 * one. Every change goes through its action, which checks the permission and the rules.
 */
class UsersPage extends Component
{
    public string $search = '';

    /** Whether the drawer is open. */
    public bool $drawer = false;

    /** The user the drawer manages; null while adding a new user. */
    public ?int $editing = null;

    public string $name = '';

    public string $email = '';

    public string $role = '';

    /** What the last change did or why it was refused, for the page's status line. */
    public ?string $status = null;

    public ?string $refusal = null;

    /**
     * The temporary password from a reset, shown in this response only: it is never public, so it never reaches the
     * component's state in the browser.
     */
    protected ?string $temporaryPassword = null;

    public function mount(): void
    {
        $this->actor();
    }

    public function create(): void
    {
        $this->actor();
        $this->resetForm();
        $this->editing = null;
        $this->drawer = true;
    }

    public function edit(int $id): void
    {
        $user = app(FindUser::class)->handle($this->actor(), $id);

        $this->resetForm();
        $this->editing = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->role?->value ?? '';
        $this->drawer = true;
    }

    /**
     * Invites the new user, or saves the one being managed.
     */
    public function save(): void
    {
        $data = ['name' => $this->name, 'email' => $this->email, 'role' => $this->role];

        if ($this->editing === null) {
            $this->attempt(function (Actor $actor) use ($data): void {
                [$user, $sent] = app(InviteUser::class)->handle($actor, $data);
                $this->finish($sent ? "Invited {$user->email}." : "Added {$user->email}, but the mail could not be sent. Open them and press Resend invite.");
            });

            return;
        }

        $this->attempt(function (Actor $actor) use ($data): void {
            $user = $this->selected();
            app(UpdateUser::class)->handle($actor, $user, $data);
            $this->finish("Saved {$user->email}.");
        });
    }

    public function resetPassword(): void
    {
        $this->attempt(function (Actor $actor): void {
            $this->temporaryPassword = app(ResetPassword::class)->handle($actor, $this->selected());
            $this->focus('#temporary-password');
        });
    }

    public function resendInvite(): void
    {
        $this->attempt(function (Actor $actor): void {
            $sent = app(ResendInvite::class)->handle($actor, $this->selected());
            $this->status = $sent ? 'Sent a new invitation.' : 'The mail could not be sent. Check the mail settings and try again.';
        });
    }

    public function unlink(): void
    {
        $this->attempt(function (Actor $actor): void {
            app(UnlinkMicrosoft::class)->handle($actor, $this->selected());
            $this->status = 'Unlinked the Microsoft account.';
            $this->focus('#user-reset-password');
        });
    }

    public function deactivate(): void
    {
        $this->attempt(function (Actor $actor): void {
            app(DeactivateUser::class)->handle($actor, $this->selected());
            $this->status = 'Deactivated. Their sessions have ended.';
        });
    }

    public function reactivate(): void
    {
        $this->attempt(function (Actor $actor): void {
            app(ReactivateUser::class)->handle($actor, $this->selected());
            $this->status = 'Reactivated.';
        });
    }

    public function render(): View
    {
        $actor = $this->actor();

        return view('livewire.users-page', [
            'users' => app(ListUsers::class)->handle($actor, $this->search),
            'selected' => $this->editing === null ? null : app(FindUser::class)->handle($actor, $this->editing),
            'roles' => Role::cases(),
            'canCreate' => app(Permission::class)->allows($actor, 'users.create'),
            'temporaryPassword' => $this->temporaryPassword,
        ]);
    }

    /**
     * Runs a change as the signed in Admin, showing a refusal in the drawer instead of failing the request.
     *
     * @param  Closure(Actor): void  $change
     */
    private function attempt(Closure $change): void
    {
        $actor = $this->actor();
        $this->status = null;
        $this->refusal = null;

        try {
            $change($actor);
        } catch (ActionRefused $e) {
            $this->refusal = $e->getMessage();
            $this->focus('#user-refusal');
        } catch (ValidationException $e) {
            $this->focus('[aria-invalid="true"]');

            throw $e;
        }
    }

    /**
     * Asks the drawer to move focus to the element the selector names once this response is on the page.
     */
    private function focus(string $selector): void
    {
        $this->dispatch('focus-in-drawer', selector: $selector);
    }

    private function finish(string $status): void
    {
        $this->drawer = false;
        $this->resetForm();
        $this->status = $status;
    }

    private function resetForm(): void
    {
        $this->reset('name', 'email', 'role', 'status', 'refusal');
        $this->resetErrorBag();
    }

    private function selected(): User
    {
        return app(FindUser::class)->handle($this->actor(), (int) $this->editing);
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
