<?php

namespace App\Support;

/**
 * Text placed into a Markdown mail.
 */
final class MailMarkdown
{
    /**
     * Escapes the brackets and backslashes that would open or end a Markdown link, so typed text stays plain text.
     */
    public static function text(string $text): string
    {
        return addcslashes($text, '\\[]');
    }
}
