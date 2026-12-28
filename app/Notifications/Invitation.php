<?php

namespace App\Notifications;

use App\Support\MailMarkdown;
use App\Support\Organization;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * The email inviting someone to the tracker, sent at once so a mail failure shows to whoever invited them.
 */
class Invitation extends Notification
{
    /**
     * @param  string  $url  where the button goes: the set-password link, or the sign-in page when there is no password
     * @param  bool  $setsPassword  whether the link sets a password
     * @param  string|null  $provider  the sign in provider's display name, when one is set up
     */
    public function __construct(public readonly string $url, public readonly bool $setsPassword, public readonly ?string $provider) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $app = config('app.name');
        $first = MailMarkdown::text(Str::before(trim((string) ($notifiable->name ?? '')), ' '));
        $organization = Organization::name();
        $relies = $organization === null ? 'we rely' : MailMarkdown::text($organization).' relies';
        $mail = (new MailMessage)->subject("You are invited to {$app}")->greeting($first === '' ? 'Hi' : "Hi {$first}")
            ->line("You have been given access to {$app}. It is where we record every place {$relies} on encryption and track getting each one ready for quantum computers.");

        if (! $this->setsPassword) {
            return $mail->line("Sign in with {$this->provider} using this email address.")->action('Sign in', $this->url);
        }

        $mail->action('Set your password', $this->url)->line('The link works once and lasts 7 days.');

        return $this->provider === null ? $mail
            : $mail->line("You can instead sign in with {$this->provider} using this email address, at ".route('login'));
    }
}
