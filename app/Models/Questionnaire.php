<?php

namespace App\Models;

use App\Enums\QuestionnaireStatus;
use Carbon\CarbonInterface;
use Database\Factories\QuestionnaireFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One round of the PQC questionnaire sent to a vendor: its status, its dates and a summary of the reply. Hybrid ML-KEM
 * support is yes, no, or null while not known.
 */
class Questionnaire extends Model
{
    /** @use HasFactory<QuestionnaireFactory> */
    use HasFactory;

    /**
     * The fields a person sets, with their labels.
     *
     * @var array<string, string>
     */
    public const array FIELDS = [
        'round_label' => 'Round',
        'status' => 'Status',
        'sent_on' => 'Sent',
        'due_on' => 'Due',
        'received_on' => 'Received',
        'follow_up_on' => 'Next follow-up',
        'pqc_roadmap_on' => 'PQC roadmap date',
        'hybrid_ml_kem' => 'Hybrid ML-KEM today',
        'summary' => 'Summary',
    ];

    /**
     * The date fields.
     *
     * @var list<string>
     */
    public const array DATES = ['sent_on', 'due_on', 'received_on', 'follow_up_on', 'pqc_roadmap_on'];

    protected $guarded = ['id'];

    /**
     * The column defaults, so a round made in code reads the same before and after it is saved.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'not_sent',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => QuestionnaireStatus::class,
            'sent_on' => 'date',
            'due_on' => 'date',
            'received_on' => 'date',
            'follow_up_on' => 'date',
            'pqc_roadmap_on' => 'date',
            'hybrid_ml_kem' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Vendor, $this>
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * Its reply files, in the order attached.
     *
     * @return HasMany<Attachment, $this>
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class)->orderBy('id');
    }

    /**
     * Yes, No or Not known.
     */
    public function hybridLabel(): string
    {
        return match ($this->hybrid_ml_kem) {
            true => 'Yes',
            false => 'No',
            null => 'Not known',
        };
    }

    /**
     * The fields as the audit log records them: the status by value and dates as YYYY-MM-DD.
     *
     * @return array<string, mixed>
     */
    public function auditValues(): array
    {
        $values = [];

        foreach (array_keys(self::FIELDS) as $field) {
            $value = $this->getAttribute($field);

            $values[$field] = match (true) {
                $value instanceof QuestionnaireStatus => $value->value,
                $value instanceof CarbonInterface => $value->toDateString(),
                default => $value,
            };
        }

        return $values;
    }
}
