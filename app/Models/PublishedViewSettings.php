<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The one row of published view settings: the item fields the published view shows. Without a row the view shows the
 * default fields.
 */
class PublishedViewSettings extends Model
{
    protected $table = 'published_view_settings';

    protected $fillable = ['visible_fields'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['visible_fields' => 'array'];
    }

    public static function current(): ?self
    {
        return self::query()->first();
    }
}
