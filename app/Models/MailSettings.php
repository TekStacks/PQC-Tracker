<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The one row of mail settings. Without a row or a signature, mail signs off with the app's name.
 */
class MailSettings extends Model
{
    protected $table = 'mail_settings';

    protected $fillable = ['signature'];

    public static function current(): ?self
    {
        return self::query()->first();
    }
}
