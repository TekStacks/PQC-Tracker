<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * A short security email about a change to the account, sent at once and never queued.
 */
class SecurityNotice extends Notification
{
    public const NOT_YOU = 'If this was not you, change your password and tell your tracker admin.';

    public const BY_ADMIN = 'If you did not expect this, contact your administrator.';

    /**
     * @param  string  $closing  the last line: what to do if the change was unexpected
     */
    public function __construct(public readonly string $subject, public readonly string $body, public readonly string $closing = self::NOT_YOU) {}

    /**
     * The notice that a sign in provider's account was linked to the person's account.
     *
     * @param  string  $label  the provider's display name
     * @param  string|null  $account  the provider account's email, when known
     */
    public static function linked(string $label, ?string $account): self
    {
        return new self(
            "Your {$label} account was linked",
            "Your {$label} account".($account ? " ({$account})" : '').' was linked and can now be used to sign in as you.',
        );
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $first = Str::before(trim((string) ($notifiable->name ?? '')), ' ');

        return (new MailMessage)->subject($this->subject)->greeting($first === '' ? 'Hi' : "Hi {$first}")
            ->line($this->body)->line($this->closing);
    }
}
