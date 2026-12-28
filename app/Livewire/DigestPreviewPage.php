<?php

namespace App\Livewire;

use App\Actions\Digest\SendTestDigest;
use App\Livewire\Concerns\WorksOnItems;
use App\Mail\MonthlyDigest;
use App\Queries\Digest\BuildDigest;
use App\Queries\Stakeholders\FindStakeholder;
use App\Support\Abilities\Permission;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * A stakeholder's digest for the current month so far, shown as the email would read, for Editors and Admins, or a
 * notice saying why nothing is sent. An Admin sends it to themselves as a test.
 */
class DigestPreviewPage extends Component
{
    use WorksOnItems;

    #[Locked]
    public int $stakeholderId;

    /** What the last test send did. */
    public ?string $notice = null;

    public function mount(int $stakeholderId): void
    {
        $this->stakeholderId = $stakeholderId;
    }

    /**
     * Sends this digest to the signed in Admin as a test.
     */
    public function sendTest(): void
    {
        $actor = $this->actor();
        $stakeholder = app(FindStakeholder::class)->handle($actor, $this->stakeholderId);

        try {
            $address = app(SendTestDigest::class)->handle($actor, $stakeholder);
        } catch (AuthorizationException) {
            abort(403, 'Not allowed.');
        }

        $this->notice = "Test digest sent to {$address}.";
        $this->focus('#digest-notice');
    }

    public function render(): View
    {
        $actor = $this->actor();
        $stakeholder = app(FindStakeholder::class)->handle($actor, $this->stakeholderId);
        $digest = app(BuildDigest::class)->currentMonth($actor, $stakeholder);
        $mail = new MonthlyDigest($digest);

        $unsent = match (true) {
            $stakeholder->deactivated_at !== null => "{$stakeholder->name} is deactivated, so nothing is sent.",
            ! $stakeholder->digest_enabled => "The monthly digest is off for {$stakeholder->name}, so nothing is sent.",
            $digest->isEmpty() => "Nothing changed and nothing is coming up, so {$stakeholder->name} gets no digest for {$digest->from->format('F')} so far.",
            default => null,
        };

        return view('livewire.digest-preview-page', [
            'stakeholder' => $stakeholder,
            'unsent' => $unsent,
            'subject' => $unsent === null ? $mail->envelope()->subject : null,
            // Links in the previewed mail open in a new tab rather than loading the tracker inside the frame.
            'html' => $unsent === null ? preg_replace('/<head>/', '<head><base target="_blank">', $mail->render(), 1) : null,
            'canTest' => app(Permission::class)->allows($actor, 'digests.test_send'),
        ]);
    }
}
