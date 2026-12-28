<?php

namespace App\Mail;

use App\Actions\Digest\RecordDigestFailure;
use App\Support\Actor\Actor;
use App\Support\Actor\Channel;
use App\Support\Digest\Digest;
use App\Support\Digest\UnsubscribeToken;
use App\Support\MailMarkdown;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Throwable;

/**
 * A stakeholder's digest: what changed on their items and vendors in the period, and what is coming up. HTML with a
 * text alternative. It keeps only what the mail shows, so the queued job carries no other detail, with typed text
 * escaped so it never becomes a link. A digest sent on a run carries its stakeholder's unsubscribe link, in the
 * body and in the one click headers; a test send carries none.
 */
class MonthlyDigest extends Mailable implements ShouldQueue
{
    use Queueable;

    /** The period's month, such as "November 2026". */
    public string $month;

    /** @var list<array{label: string, url: string, lines: list<string>}> */
    public array $changes;

    /** @var list<array{label: string, url: string, line: string}> */
    public array $comingUp;

    /** The stakeholder's unsubscribe link; none on a test send. */
    public ?string $unsubscribeUrl = null;

    /**
     * @param  bool  $test  whether this is a test send, which its subject says
     * @param  string|null  $period  the month of the run that sent it, such as "2026-11"; none for a test send
     * @param  int|null  $stakeholderId  the stakeholder it went to on that run
     */
    public function __construct(Digest $digest, public bool $test = false, public ?string $period = null, public ?int $stakeholderId = null)
    {
        $this->month = $digest->from->format('F Y');
        $this->changes = array_map(fn (array $change): array => [
            'label' => MailMarkdown::text($change['label']),
            'url' => $change['url'],
            'lines' => array_map(MailMarkdown::text(...), $change['lines']),
        ], $digest->changes);
        $this->comingUp = array_map(fn (array $soon): array => [
            'label' => MailMarkdown::text($soon['label']),
            'url' => $soon['url'],
            'line' => MailMarkdown::text($soon['line']),
        ], $digest->comingUp);

        if ($stakeholderId !== null) {
            $this->unsubscribeUrl = route('digest.unsubscribe', ['token' => UnsubscribeToken::for($stakeholderId)]);
        }
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->test ? '[Test] ' : '').config('app.name').' digest for '.$this->month);
    }

    public function headers(): Headers
    {
        if ($this->unsubscribeUrl === null) {
            return new Headers;
        }

        return new Headers(text: [
            'List-Unsubscribe' => "<{$this->unsubscribeUrl}>",
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.monthly-digest');
    }

    /**
     * Records on its run that delivery failed for good. A test send belongs to no run and records nothing.
     */
    public function failed(Throwable $e): void
    {
        if ($this->period === null) {
            return;
        }

        app(RecordDigestFailure::class)->handle(Actor::system(Channel::Queue, 'Digest email'), $this->period, (int) $this->stakeholderId,
            $this->to[0]['address'] ?? null, $e->getMessage());
    }
}
