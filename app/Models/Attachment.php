<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A reply file attached to a questionnaire round: the name it was uploaded as, its size in bytes, its sha256, and
 * where it is stored on the private disk.
 */
class Attachment extends Model
{
    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Questionnaire, $this>
     */
    public function questionnaire(): BelongsTo
    {
        return $this->belongsTo(Questionnaire::class);
    }

    /**
     * The fields as the audit log records them.
     *
     * @return array{file_name: string, size: int, sha256: string}
     */
    public function auditValues(): array
    {
        return ['file_name' => $this->file_name, 'size' => $this->size, 'sha256' => $this->sha256];
    }
}
