<?php

namespace App\Support\Digest;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * The one token a digest's unsubscribe link carries: the stakeholder's id, encrypted and authenticated with the app
 * key under a purpose of its own, so the link shows no id and no other encrypted value passes for it.
 */
class UnsubscribeToken
{
    private const string PURPOSE = 'digest-unsubscribe:';

    /**
     * A URL safe token for the stakeholder.
     */
    public static function for(int $stakeholderId): string
    {
        return rtrim(strtr(Crypt::encryptString(self::PURPOSE.$stakeholderId), '+/', '-_'), '=');
    }

    /**
     * The stakeholder id the token holds, or null when it was changed, cut short or made for anything else.
     */
    public static function stakeholderId(string $token): ?int
    {
        try {
            $value = Crypt::decryptString(strtr($token, '-_', '+/'));
        } catch (DecryptException) {
            return null;
        }

        $id = str_starts_with($value, self::PURPOSE) ? substr($value, strlen(self::PURPOSE)) : '';

        return ctype_digit($id) ? (int) $id : null;
    }
}
