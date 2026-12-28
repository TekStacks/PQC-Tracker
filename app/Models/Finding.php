<?php

namespace App\Models;

use App\Enums\FindingMatch;
use App\Enums\FindingStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One scanned row queued for review: the row as posted, its fields read for the item, and the item it matched. A
 * finding whose host and port match only a retired item names that item. A New finding a reviewer linked to an
 * item names it too.
 */
class Finding extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['status' => 'pending'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'port' => 'integer',
            'match' => FindingMatch::class,
            'status' => FindingStatus::class,
            'raw' => 'array',
            'values' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<FindingBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(FindingBatch::class, 'finding_batch_id');
    }

    /**
     * @return BelongsTo<Item, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * @return BelongsTo<Item, $this>
     */
    public function retiredItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'retired_item_id');
    }

    /**
     * The id of the item a review lands on: the item the finding matched, else the item it is linked to.
     */
    public function reviewedItemId(): ?int
    {
        return $this->item_id ?? $this->linked_item_id;
    }

    /**
     * The item a review lands on, through the loaded relations: the item the finding matched, else the item it is
     * linked to.
     */
    public function reviewedItem(): ?Item
    {
        return $this->item_id !== null ? $this->item : $this->linkedItem;
    }

    /**
     * @return BelongsTo<Item, $this>
     */
    public function linkedItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'linked_item_id');
    }
}
