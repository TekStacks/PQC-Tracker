<?php

namespace App\Livewire;

use App\Actions\Inventory\SetPublishedFields;
use App\Actions\Settings\RemoveLogo;
use App\Actions\Settings\SaveAccentColor;
use App\Actions\Settings\SaveMailSignature;
use App\Actions\Settings\SaveOidcSettings;
use App\Actions\Settings\SaveOrganizationName;
use App\Actions\Settings\SetOidcDebug;
use App\Actions\Settings\SetOidcOnlyWayIn;
use App\Actions\Settings\SetUpdateCheck;
use App\Actions\Settings\TestOidcSettings;
use App\Actions\Settings\UploadLogo;
use App\Enums\Role;
use App\Exceptions\ActionRefused;
use App\Models\MailSettings;
use App\Models\User;
use App\Queries\Inventory\ShowPublishedFields;
use App\Queries\Settings\ShowOidcSettings;
use App\Queries\Settings\ShowUpdateCheck;
use App\Support\Abilities\Permission;
use App\Support\Accent;
use App\Support\Actor\Actor;
use App\Support\Actor\Channel;
use App\Support\Logo;
use App\Support\Organization;
use App\Support\PublishedFields;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * The Admin Settings page. The General tab holds the Microsoft sign-in provider, who may sign up on their own, the only
 * way in switch, debug mode, the fields the published view shows and the daily update check; the Branding tab holds
 * the organization name, the four logo slots, the accent color and the mail signature. Every change goes through its
 * settings action, which checks the permission and the rules.
 */
class SettingsPage extends Component
{
    use WithFileUploads;

    /** The tab shown: general or branding. */
    #[Url]
    public string $tab = 'general';

    public string $display_name = '';

    public string $issuer_url = '';

    public string $client_id = '';

    /** A replacement secret as typed; the saved one is never read into the page. */
    public string $client_secret = '';

    /** One domain per line or separated by commas. */
    public string $allowed_domains = '';

    public string $default_role = '';

    /** What the last change did or why it was refused, shown beside the control that made it: save, only-way-in, debug, published-fields, update-check, organization-name, logo-<slot>, accent-color or signature. */
    public ?string $messageFor = null;

    public ?string $status = null;

    public ?string $refusal = null;

    /** The last Test's outcome and what it found, until the next change. */
    public ?bool $testPassed = null;

    public ?string $testMessage = null;

    /** @var list<string> the fields ticked for the published view */
    public array $publishedFields = [];

    /** What follows "Regards," in account mail; blank for the app's name. */
    public string $signature = '';

    /** The organization's name as typed; blank for none. */
    public string $organizationName = '';

    /** The accent color as typed, # and six hex digits; blank for the stock colors. */
    public string $accentColor = '';

    /** @var array<string, ?TemporaryUploadedFile> the file chosen for each logo slot, until it is uploaded */
    public array $logos = [];

    public function mount(): void
    {
        $this->fillForm();
        $this->publishedFields = app(ShowPublishedFields::class)->handle($this->actor());
        $this->signature = MailSettings::current()?->signature ?? '';
        $this->organizationName = Organization::name() ?? '';
        $this->accentColor = Accent::color() ?? '';
    }

    /**
     * Saves the organization name, on the Branding tab. An error shows under the field.
     */
    public function saveOrganizationName(): void
    {
        $this->tab = 'branding';
        $this->attempt('organization-name', function (Actor $actor): void {
            try {
                app(SaveOrganizationName::class)->handle($actor, $this->organizationName);
            } catch (ValidationException $e) {
                throw ValidationException::withMessages(['organizationName' => $e->errors()['organization_name']]);
            }
            $this->organizationName = Organization::name() ?? '';
            $this->status = 'Saved the organization name.';
        });
    }

    /**
     * Puts the file chosen for a logo slot in that slot, on the Branding tab. A refusal shows under the slot.
     */
    public function uploadLogo(string $slot): void
    {
        abort_unless(isset(Logo::SLOTS[$slot]), 404);
        $this->tab = 'branding';
        $key = "logos.{$slot}";
        $refused = $this->getErrorBag()->get($key);

        $this->attempt("logo-{$slot}", function (Actor $actor) use ($slot, $key, $refused): void {
            $file = $this->logos[$slot] ?? null;
            if (! $file instanceof TemporaryUploadedFile) {
                // A refused upload never arrives, so its reason stays.
                throw ValidationException::withMessages([$key => $refused ?: 'Choose a PNG, JPEG or WebP image.']);
            }

            try {
                app(UploadLogo::class)->handle($actor, $slot, $file);
            } catch (ValidationException $e) {
                throw ValidationException::withMessages([$key => $e->errors()['logo'] ?? []]);
            } finally {
                $file->delete();
                $this->logos[$slot] = null;
            }
            $this->status = 'Saved the '.Logo::SLOTS[$slot].' logo.';
            $this->focusSlot($slot);
        });
    }

    /**
     * Clears a slot's refusal once a new file for it arrives.
     */
    public function updatedLogos(mixed $value, string $slot): void
    {
        $this->resetErrorBag("logos.{$slot}");
    }

    /**
     * Removes the logo from a slot, on the Branding tab.
     */
    public function removeLogo(string $slot): void
    {
        abort_unless(isset(Logo::SLOTS[$slot]), 404);
        $this->tab = 'branding';
        $this->attempt("logo-{$slot}", function (Actor $actor) use ($slot): void {
            app(RemoveLogo::class)->handle($actor, $slot);
            $this->status = 'Removed the '.Logo::SLOTS[$slot].' logo.';
            $this->focusSlot($slot);
        });
    }

    /**
     * Sends focus to a slot's file input once the page has updated, since the control that was pressed may be gone.
     */
    private function focusSlot(string $slot): void
    {
        $this->dispatch('focus-element', selector: '#logo-'.str_replace('_', '-', $slot));
    }

    /**
     * Saves the accent color, on the Branding tab. An error shows under the field.
     */
    public function saveAccentColor(): void
    {
        $this->tab = 'branding';
        $this->attempt('accent-color', function (Actor $actor): void {
            try {
                app(SaveAccentColor::class)->handle($actor, $this->accentColor);
            } catch (ValidationException $e) {
                throw ValidationException::withMessages(['accentColor' => $e->errors()['accent_color']]);
            }
            $this->accentColor = Accent::color() ?? '';
            $this->status = $this->accentColor === '' ? 'Cleared the accent color.' : 'Saved the accent color.';
        });
    }

    /**
     * Clears the accent color, returning the stock colors, on the Branding tab.
     */
    public function clearAccentColor(): void
    {
        $this->accentColor = '';
        $this->saveAccentColor();
        if ($this->accentColor === '') {
            $this->dispatch('focus-element', selector: '#accent-color');
        }
    }

    /**
     * Saves the mail signature, on the Branding tab. An error shows under the field.
     */
    public function saveSignature(): void
    {
        $this->tab = 'branding';
        $this->attempt('signature', function (Actor $actor): void {
            app(SaveMailSignature::class)->handle($actor, $this->signature);
            $this->signature = MailSettings::current()?->signature ?? '';
            $this->status = 'Saved the mail signature.';
        });
    }

    /**
     * Saves the fields ticked for the published view. An error shows under the list.
     */
    public function savePublishedFields(): void
    {
        $this->attempt('published-fields', function (Actor $actor): void {
            try {
                app(SetPublishedFields::class)->handle($actor, $this->publishedFields);
            } catch (ValidationException $e) {
                throw ValidationException::withMessages(['publishedFields' => $e->errors()['fields']]);
            }
            $this->publishedFields = app(ShowPublishedFields::class)->handle($actor);
            $this->status = 'Saved the published view fields.';
        });
    }

    /**
     * Saves the provider through the settings action. A blank secret keeps the saved one.
     */
    public function save(): void
    {
        $this->attempt('save', function (Actor $actor): void {
            app(SaveOidcSettings::class)->handle($actor, [
                'display_name' => $this->display_name,
                'issuer_url' => $this->issuer_url,
                'client_id' => $this->client_id,
                'client_secret' => $this->client_secret,
                'allowed_domains' => preg_split('/[\r\n,]+/', $this->allowed_domains, flags: PREG_SPLIT_NO_EMPTY),
                'default_role' => $this->default_role !== '' ? $this->default_role : null,
            ]);
            $this->fillForm();
            $this->status = 'Saved.';
        });
    }

    /**
     * Tests the issuer as typed. A pass for the saved issuer records when it passed.
     */
    public function test(): void
    {
        $this->attempt('save', function (Actor $actor): void {
            $result = app(TestOidcSettings::class)->handle($actor, $this->issuer_url);
            $this->testPassed = $result->found;
            $this->testMessage = $result->message;
        });
    }

    /**
     * Turns "Only allow sign in with Microsoft" on or off, showing the action's refusal when it cannot be turned on.
     */
    public function setOnlyWayIn(bool $on): void
    {
        $this->attempt('only-way-in', function (Actor $actor) use ($on): void {
            app(SetOidcOnlyWayIn::class)->handle($actor, $on);
            $label = app(ShowOidcSettings::class)->handle($actor)->settings?->label() ?? 'Microsoft';
            $this->status = ($on ? 'Turned on' : 'Turned off')." Only allow sign in with {$label}.";
        });
    }

    /**
     * Turns debug on, forgetting the last recorded sign-in, or off.
     */
    public function setDebug(bool $on): void
    {
        $this->attempt('debug', function (Actor $actor) use ($on): void {
            app(SetOidcDebug::class)->handle($actor, $on);
            $this->status = $on ? 'Debug turned on.' : 'Debug turned off.';
        });
    }

    /**
     * Turns the daily update check on or off.
     */
    public function setUpdateCheck(bool $on): void
    {
        $this->attempt('update-check', function (Actor $actor) use ($on): void {
            app(SetUpdateCheck::class)->handle($actor, $on);
            $this->status = $on ? 'Update check turned on.' : 'Update check turned off.';
        });
    }

    public function render(): View
    {
        $shown = app(ShowOidcSettings::class)->handle($this->actor());

        return view('livewire.settings-page', [
            'branding' => $this->tab === 'branding',
            'settings' => $shown->settings,
            'roles' => array_filter(Role::cases(), fn (Role $role): bool => $role !== Role::Admin),
            'secretSaved' => $shown->secretSaved,
            'linkedAdmin' => $shown->linkedAdmin,
            'attempt' => $shown->attempt,
            'signedInAfterTest' => $shown->signedInAfterTest,
            'fieldChoices' => PublishedFields::choices(),
            'updateCheck' => app(ShowUpdateCheck::class)->handle($this->actor()),
            'canChooseFields' => app(Permission::class)->allows($this->actor(), 'published_fields.update'),
        ]);
    }

    /**
     * Runs a change as the signed in Admin, showing a refusal on the page instead of failing the request.
     *
     * @param  string  $control  where the page shows the outcome: save, only-way-in, debug, published-fields, update-check, organization-name, logo-<slot>, accent-color or signature
     * @param  Closure(Actor): void  $change
     */
    private function attempt(string $control, Closure $change): void
    {
        $actor = $this->actor();
        $this->reset('status', 'refusal', 'testPassed', 'testMessage');
        $this->messageFor = $control;
        $this->resetErrorBag();

        try {
            $change($actor);
        } catch (ActionRefused $e) {
            $this->refusal = $e->getMessage();
        } catch (ValidationException $e) {
            $this->dispatch('focus-first-error');

            throw $e;
        }
    }

    /**
     * Fills the fields from the saved settings, leaving the secret blank.
     */
    private function fillForm(): void
    {
        $settings = app(ShowOidcSettings::class)->handle($this->actor())->settings;
        $this->display_name = $settings?->display_name ?? '';
        $this->issuer_url = $settings?->issuer_url ?? '';
        $this->client_id = $settings?->client_id ?? '';
        $this->client_secret = '';
        $this->allowed_domains = implode("\n", $settings?->allowed_domains ?? []);
        $this->default_role = $settings?->default_role?->value ?? '';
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
