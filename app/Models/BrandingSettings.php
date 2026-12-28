<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The one row of branding settings: the organization's name, its logos and its accent color. Without a row or a value,
 * the tracker names no organization and shows the stock mark and colors.
 */
class BrandingSettings extends Model
{
    protected $table = 'branding_settings';

    protected $fillable = ['organization_name', 'logos', 'accent_color'];

    public static function current(): ?self
    {
        return self::query()->first();
    }

    protected function casts(): array
    {
        return ['logos' => 'array'];
    }
}
