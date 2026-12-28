<?php

namespace App\Models;

use App\Enums\QuestionnaireStatus;
use App\Enums\VendorRole;
use Carbon\CarbonInterface;
use Database\Factories\VendorFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A company that runs or supplies systems in the inventory. A retired vendor is kept but no longer offered; a flagged
 * vendor needs someone to check it.
 */
class Vendor extends Model
{
    /** @use HasFactory<VendorFactory> */
    use HasFactory;

    /**
     * The fields a person sets, with their labels.
     *
     * @var array<string, string>
     */
    public const array FIELDS = [
        'name' => 'Name',
        'role' => 'Role',
        'contact_name' => 'Contact name',
        'contact_email' => 'Contact email',
        'contract_renews_on' => 'Contract renewal date',
        'notes' => 'Notes',
    ];

    protected $guarded = ['id'];

    /**
     * The column defaults, so a vendor made in code reads the same before and after it is saved.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'needs_check' => false,
        'version' => 1,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => VendorRole::class,
            'contract_renews_on' => 'date',
            'needs_check' => 'boolean',
            'retired_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    /**
     * @return HasMany<Item, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    /**
     * Its questionnaire rounds.
     *
     * @return HasMany<Questionnaire, $this>
     */
    public function questionnaires(): HasMany
    {
        return $this->hasMany(Questionnaire::class);
    }

    /**
     * Its questionnaire round added last.
     *
     * @return HasOne<Questionnaire, $this>
     */
    public function latestQuestionnaire(): HasOne
    {
        return $this->hasOne(Questionnaire::class)->latestOfMany('id');
    }

    /**
     * Its questionnaire round added last among those not "Not sent".
     *
     * @return HasOne<Questionnaire, $this>
     */
    public function latestSentQuestionnaire(): HasOne
    {
        return $this->hasOne(Questionnaire::class)->ofMany(
            ['id' => 'max'],
            fn (Builder $query) => $query->where('status', '!=', QuestionnaireStatus::NotSent->value),
        );
    }

    /**
     * The round that stands for its questionnaire status: the latest one sent, else the latest added, else none.
     */
    public function statusQuestionnaire(): ?Questionnaire
    {
        return $this->latestSentQuestionnaire ?? $this->latestQuestionnaire;
    }

    /**
     * The stakeholders assigned to it.
     *
     * @return BelongsToMany<Stakeholder, $this>
     */
    public function stakeholders(): BelongsToMany
    {
        return $this->belongsToMany(Stakeholder::class, 'vendor_stakeholder')->withTimestamps();
    }

    /**
     * The fields and the check flag as the audit log records them: the role by value and dates as YYYY-MM-DD.
     *
     * @return array<string, mixed>
     */
    public function auditValues(): array
    {
        $values = [];

        foreach ([...array_keys(self::FIELDS), 'needs_check'] as $field) {
            $value = $this->getAttribute($field);

            $values[$field] = match (true) {
                $value instanceof VendorRole => $value->value,
                $value instanceof CarbonInterface => $value->toDateString(),
                default => $value,
            };
        }

        return $values;
    }
}
