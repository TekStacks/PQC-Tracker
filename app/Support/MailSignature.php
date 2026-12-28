<?php

namespace App\Support;

use App\Models\MailSettings;

/**
 * What follows "Regards," in the tracker's account mail.
 */
final class MailSignature
{
    /**
     * The saved signature, else the app's name, as plain text in a Markdown mail with its line breaks kept.
     */
    public static function markdown(): string
    {
        $signature = MailSettings::current()?->signature ?? (string) config('app.name');

        return implode('<br>', array_map(fn (string $line): string => e(MailMarkdown::text($line)), preg_split('/\R/', $signature)));
    }
}
