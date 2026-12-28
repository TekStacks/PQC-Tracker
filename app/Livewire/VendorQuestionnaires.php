<?php

namespace App\Livewire;

use App\Actions\Questionnaires\AttachQuestionnaireFile;
use App\Actions\Questionnaires\CreateQuestionnaire;
use App\Actions\Questionnaires\DeleteAttachment;
use App\Actions\Questionnaires\UpdateQuestionnaire;
use App\Enums\QuestionnaireStatus;
use App\Exceptions\ActionRefused;
use App\Livewire\Concerns\WorksOnItems;
use App\Livewire\Forms\QuestionnaireForm;
use App\Models\Attachment;
use App\Models\Questionnaire;
use App\Models\Vendor;
use App\Queries\Inventory\FindVendor;
use App\Queries\Questionnaires\FindAttachment;
use App\Queries\Questionnaires\FindQuestionnaire;
use App\Queries\Questionnaires\ListVendorQuestionnaires;
use App\Support\Abilities\Permission;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * A vendor's questionnaire rounds, as a section of its page. An Editor adds a round while the vendor is not retired
 * and edits any, moving it to any status, and attaches or deletes the vendor's reply files on each round; a Viewer
 * reads them and downloads the files.
 */
class VendorQuestionnaires extends Component
{
    use WithFileUploads, WorksOnItems {
        WithFileUploads::_uploadErrored as reportUploadError;
    }

    #[Locked]
    public int $vendorId;

    /** The round the form edits, by id; null while it adds one. */
    #[Locked]
    public ?int $editing = null;

    public QuestionnaireForm $form;

    /** @var array<int, TemporaryUploadedFile|null> the file chosen for each round, by round id */
    public array $uploads = [];

    /** What the last save did. */
    public ?string $notice = null;

    public ?string $refusal = null;

    public function mount(int $vendorId): void
    {
        $this->vendorId = $vendorId;
        app(ListVendorQuestionnaires::class)->handle($this->actor(), $this->vendor());
    }

    /**
     * Opens a round of this vendor in the form.
     */
    public function edit(int $roundId): void
    {
        $this->clearMessages();
        $this->ensureEditor();
        $round = $this->round($roundId);

        $this->resetErrorBag();
        $this->form->fillFrom($round);
        $this->editing = $round->id;
        $this->focus('#questionnaire-round-label');
    }

    /**
     * Puts the form back to adding a round and returns focus to the Edit button of the round it held.
     */
    public function cancel(): void
    {
        $roundId = $this->editing;
        $this->clearMessages();
        $this->resetForm();

        if ($roundId !== null) {
            $this->focus("#questionnaire-edit-{$roundId}");
        }
    }

    /**
     * Adds the round in the form, or saves the one being edited.
     */
    public function saveRound(): void
    {
        $this->clearMessages();
        $this->ensureEditor();

        try {
            if ($this->editing === null) {
                $round = app(CreateQuestionnaire::class)->handle($this->actor(), $this->vendor(), $this->form->all());
                $this->notice = "Added round {$round->round_label}.";
            } else {
                $round = $this->round($this->editing);
                $changed = app(UpdateQuestionnaire::class)->handle($this->actor(), $round, $this->form->all());
                $this->notice = $changed ? "Saved round {$round->round_label}." : 'Nothing changed.';
            }
        } catch (ActionRefused $e) {
            $this->refusal = $e->getMessage();
            $this->focus('#questionnaires-status');

            return;
        } catch (ValidationException $e) {
            throw $this->onForm($e);
        }

        $this->resetForm();
        $this->focus('#questionnaires-status');
    }

    /**
     * Attaches the file chosen for a round of this vendor.
     */
    public function attach(int $roundId): void
    {
        $this->clearMessages();
        $this->ensureEditor();
        $round = $this->round($roundId);
        $key = "uploads.{$round->id}";
        $file = $this->uploads[$round->id] ?? null;

        if (! $file instanceof TemporaryUploadedFile) {
            $this->focus("#questionnaire-upload-{$round->id}");

            // A refused upload never arrives, so its reason is already shown and stays.
            if ($this->getErrorBag()->has($key)) {
                return;
            }

            throw ValidationException::withMessages([$key => 'Choose a PDF, DOCX or XLSX file.']);
        }

        try {
            $attachment = app(AttachQuestionnaireFile::class)->handle($this->actor(), $round, $file);
        } catch (ValidationException $e) {
            $this->focus("#questionnaire-upload-{$round->id}");

            throw ValidationException::withMessages([$key => $e->errors()['file'] ?? []]);
        } finally {
            $file->delete();
            $this->uploads[$round->id] = null;
        }

        $this->resetErrorBag($key);
        $this->notice = "Attached {$attachment->file_name} to round {$round->round_label}.";
        $this->focus('#questionnaires-status');
    }

    /**
     * Clears a round's upload refusal once a new file for it arrives.
     */
    public function updatedUploads(mixed $value, int|string $roundId): void
    {
        $this->resetErrorBag("uploads.{$roundId}");
    }

    /**
     * Drops the file chosen before for a round when a new upload for it is refused or fails, then shows why.
     */
    public function _uploadErrored($name, $errorsInJson, $isMultiple): void
    {
        $roundId = str($name)->after('uploads.')->toString();
        $earlier = $this->uploads[$roundId] ?? null;

        if ($earlier instanceof TemporaryUploadedFile) {
            $earlier->delete();
            $this->uploads[$roundId] = null;
        }

        $this->reportUploadError($name, $errorsInJson, $isMultiple);
    }

    /**
     * Deletes a file attached to a round of this vendor.
     */
    public function deleteAttachment(int $attachmentId): void
    {
        $this->clearMessages();
        $this->ensureEditor();
        $attachment = $this->attachment($attachmentId);

        app(DeleteAttachment::class)->handle($this->actor(), $attachment);

        $this->notice = "Deleted {$attachment->file_name} from round {$attachment->questionnaire->round_label}.";
        $this->focus('#questionnaires-status');
    }

    /**
     * Shows or hides the add form after the vendor is retired or restored.
     */
    #[On('vendor-retirement-changed')]
    public function vendorRetirementChanged(): void {}

    public function render(): View
    {
        $actor = $this->actor();
        $vendor = $this->vendor();

        return view('livewire.vendor-questionnaires', [
            'vendor' => $vendor,
            'rounds' => app(ListVendorQuestionnaires::class)->handle($actor, $vendor),
            'canEdit' => app(Permission::class)->allows($actor, 'questionnaires.edit'),
            'statuses' => QuestionnaireStatus::cases(),
            'editingLabel' => $this->editing === null ? null : $this->round($this->editing)->round_label,
        ]);
    }

    private function vendor(): Vendor
    {
        return app(FindVendor::class)->handle($this->actor(), $this->vendorId);
    }

    /**
     * A round of this vendor; a round of another vendor answers 404.
     */
    private function round(int $roundId): Questionnaire
    {
        return app(FindQuestionnaire::class)->handle($this->actor(), $this->vendorId, $roundId);
    }

    /**
     * A file on a round of this vendor; a file on another vendor's round answers 404.
     */
    private function attachment(int $attachmentId): Attachment
    {
        $attachment = app(FindAttachment::class)->handle($this->actor(), $attachmentId);
        $this->round($attachment->questionnaire_id);

        return $attachment;
    }

    private function ensureEditor(): void
    {
        if (! app(Permission::class)->allows($this->actor(), 'questionnaires.edit')) {
            throw new AuthorizationException;
        }
    }

    private function resetForm(): void
    {
        $this->form->reset();
        $this->editing = null;
        $this->resetErrorBag();
    }

    private function clearMessages(): void
    {
        $this->notice = null;
        $this->refusal = null;
    }
}
