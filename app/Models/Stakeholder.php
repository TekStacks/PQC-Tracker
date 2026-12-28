<?php

namespace App\Models;

use Database\Factories\StakeholderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A person told about the items and vendors they are assigned to. A stakeholder is never deleted; a deactivated one
 * keeps its assignments and cannot be newly assigned.
 */
class Stakeholder extends Model
{
    /** @use HasFactory<StakeholderFactory> */
    use HasFactory;

    /**
     * The fields a person sets, with their labels.
     *
     * @var array<string, string>
     */
    public const array FIELDS = [
        'name' => 'Name',
        'email' => 'Email',
        'title' => 'Title',
        'digest_enabled' => 'Monthly digest',
    ];

    protected $guarded = ['id'];

    /**
     * The column defaults, so a stakeholder made in code reads the same before and after it is saved.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'digest_enabled' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'digest_enabled' => 'boolean',
            'unsubscribed_at' => 'datetime',
            'deactivated_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsToMany<Item, $this>
     */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class)->withTimestamps();
    }

    /**
     * @return BelongsToMany<Vendor, $this>
     */
    public function vendors(): BelongsToMany
    {
        return $this->belongsToMany(Vendor::class, 'vendor_stakeholder')->withTimestamps();
    }

    /**
     * Whether their digest is off because they unsubscribed from it, rather than an Editor turning it off.
     */
    public function unsubscribedFromDigest(): bool
    {
        return ! $this->digest_enabled && $this->unsubscribed_at !== null;
    }

    /**
     * The fields as the audit log records them.
     *
     * @return array<string, mixed>
     */
    public function auditValues(): array
    {
        return $this->only(array_keys(self::FIELDS));
    }
}
