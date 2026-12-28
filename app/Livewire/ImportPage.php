<?php

namespace App\Livewire;

use App\Actions\Inventory\CancelImport;
use App\Actions\Inventory\CommitImport;
use App\Actions\Inventory\StageImport;
use App\Exceptions\ActionRefused;
use App\Livewire\Concerns\WorksOnItems;
use App\Queries\Inventory\FindScanDownload;
use App\Queries\Inventory\PreviewImport;
use App\Support\Abilities\Permission;
use App\Support\Import\ImportOutcome;
use App\Support\Import\ImportUpload;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * The import page: upload a CSV, check the preview of every row and the vendors it would create, then commit or
 * cancel. A file that names new vendors commits only once they are confirmed. Committing opens the items list with
 * the counts.
 */
class ImportPage extends Component
{
    use WithFileUploads, WorksOnItems;

    /** @var TemporaryUploadedFile|null */
    public $file = null;

    #[Locked]
    public ?string $uploadId = null;

    #[Locked]
    public ?string $fileName = null;

    /** The fingerprint of the preview on screen, which the commit must still match. */
    #[Locked]
    public ?string $fingerprint = null;

    /** Whether the person confirmed creating the vendors the preview lists. */
    public bool $createVendors = false;

    /** Why the last upload or commit was refused. */
    public ?string $refusal = null;

    public function mount(): void
    {
        abort_unless(app(Permission::class)->allows($this->actor(), 'inventory.import'), 403, 'Not allowed.');
    }

    public function preview(): void
    {
        $this->refusal = null;

        try {
            $this->validate(['file' => ['required', 'file', 'max:'.(StageImport::MAX_BYTES / 1024)]], [
                'file.required' => 'Choose a CSV file.',
                'file.max' => 'The file is over 5 MB.',
            ]);
        } catch (ValidationException $e) {
            $this->focus('#import-file');

            throw $e;
        }

        try {
            $upload = app(StageImport::class)->handle($this->actor(), $this->file);
        } catch (ActionRefused $e) {
            $this->refuse($e->getMessage());

            return;
        } finally {
            $this->file = null;
        }

        [$this->uploadId, $this->fileName] = [$upload->id, $upload->fileName];
        $this->fingerprint = app(PreviewImport::class)->handle($this->actor(), $upload)->fingerprint;
        $this->focus('#import-summary');
    }

    public function commitImport(): void
    {
        $this->refusal = null;
        $upload = $this->upload();

        if ($upload === null || $this->fingerprint === null) {
            return;
        }

        try {
            $preview = app(CommitImport::class)->handle($this->actor(), $upload, $this->fingerprint, $this->createVendors);
        } catch (ActionRefused $e) {
            $this->refuse($e->getMessage());

            return;
        }

        session()->flash('status', "Imported {$upload->fileName}: {$preview->count(ImportOutcome::New)} new, "
            ."{$preview->count(ImportOutcome::Update)} updated, {$preview->count(ImportOutcome::Skip)} skipped.");
        $this->redirectRoute('items');
    }

    public function cancel(): void
    {
        $upload = $this->upload();

        if ($upload !== null) {
            app(CancelImport::class)->handle($this->actor(), $upload);
        }

        $this->reset('uploadId', 'fileName', 'fingerprint', 'refusal', 'createVendors');
        $this->focus('#import-file');
    }

    public function render(): View
    {
        $upload = $this->upload();
        $preview = null;

        if ($upload !== null) {
            try {
                $preview = app(PreviewImport::class)->handle($this->actor(), $upload);
            } catch (ActionRefused $e) {
                $this->reset('uploadId', 'fileName', 'fingerprint');
                $this->refusal = $e->getMessage();
            }
        }

        return view('livewire.import-page', ['preview' => $preview, 'outcomes' => ImportOutcome::cases(), 'downloads' => FindScanDownload::FILES]);
    }

    private function upload(): ?ImportUpload
    {
        return $this->uploadId === null ? null : new ImportUpload($this->uploadId, (string) $this->fileName);
    }

    /**
     * Shows the refusal and, when the upload is still there, takes the preview the page now shows as the one to commit.
     */
    private function refuse(string $message): void
    {
        $this->refusal = $message;
        $upload = $this->upload();

        if ($upload !== null) {
            try {
                $fingerprint = app(PreviewImport::class)->handle($this->actor(), $upload)->fingerprint;

                // A changed preview may list other vendors, so they are confirmed again.
                if ($fingerprint !== $this->fingerprint) {
                    $this->createVendors = false;
                }

                $this->fingerprint = $fingerprint;
            } catch (ActionRefused) {
                $this->reset('uploadId', 'fileName', 'fingerprint');
            }
        }

        $this->focus('#import-refusal');
    }
}
