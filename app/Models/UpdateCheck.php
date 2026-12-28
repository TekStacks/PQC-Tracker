<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The one row of the update check. Without a row the check is on and no newer version is known.
 */
class UpdateCheck extends Model
{
    protected $table = 'update_check';

    protected $fillable = ['enabled', 'latest_version'];

    protected $attributes = ['enabled' => true];

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }

    public static function current(): ?self
    {
        return self::query()->first();
    }

    /**
     * Whether the daily check runs.
     */
    public static function enabled(): bool
    {
        return self::current()?->enabled ?? true;
    }
}
