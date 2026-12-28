<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One post of findings by a scan token, keeping the answer it was given so a retry with the same batch id gets it
 * again.
 */
class FindingBatch extends Model
{
    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['receipt' => 'array'];
    }

    /**
     * @return BelongsTo<ScanToken, $this>
     */
    public function scanToken(): BelongsTo
    {
        return $this->belongsTo(ScanToken::class);
    }

    /**
     * @return HasMany<Finding, $this>
     */
    public function findings(): HasMany
    {
        return $this->hasMany(Finding::class);
    }
}
