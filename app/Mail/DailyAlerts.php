<?php

namespace App\Mail;

use App\Support\Alerts\DueAlert;
use App\Support\MailMarkdown;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * One recipient's alerts for the day, grouped by kind. Each subject is named and linked into the tracker, never shown
 * by host. It keeps only what the mail shows, so the queued job carries no other detail of the subject.
 */
class DailyAlerts extends Mailable implements ShouldQueue
{
    use Queueable;

    /** @var list<array{type: string, label: string, url: string, due_on: CarbonImmutable, days: int}> */
    public array $lines;

    /**
     * @param  list<DueAlert>  $alerts
     */
    public function __construct(public CarbonImmutable $day, array $alerts)
    {
        $this->lines = array_map(fn (DueAlert $alert): array => [
            'type' => $alert->type,
            'label' => MailMarkdown::text($alert->mailLabel()),
            'url' => $alert->url(),
            'due_on' => CarbonImmutable::parse($alert->dueOn),
            'days' => $alert->days,
        ], $alerts);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: config('app.name').' alerts for '.$this->day->format('F j, Y'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.daily-alerts');
    }
}
