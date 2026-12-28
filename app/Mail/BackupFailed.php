<?php

namespace App\Mail;

use App\Support\MailMarkdown;
use Carbon\CarbonImmutable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells an Admin the nightly backup failed, and why. It is sent at once rather than queued, because the failure may be
 * the database the queue runs on.
 */
class BackupFailed extends Mailable
{
    public string $reason;

    public function __construct(public CarbonImmutable $at, string $reason)
    {
        $this->reason = MailMarkdown::text($reason);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: config('app.name').' backup failed');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.backup-failed');
    }
}
