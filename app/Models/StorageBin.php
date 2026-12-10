<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * R11: one physical storage bin at the security desk.
 *
 * The number of items inside is counted from the `bin_items` table instead of
 * being stored as a column, so it can never drift out of sync with reality.
 */
class StorageBin extends Model
{
    use HasFactory;

    /**
     * Columns Eloquent may fill from the form.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'code',
        'capacity',
        'note',
    ];

    /**
     * Every found item currently stored in this bin.
     */
    public function items(): HasMany
    {
        return $this->hasMany(BinItem::class);
    }

    /**
     * How many items are inside right now.
     */
    public function usedSpace(): int
    {
        return $this->items()->count();
    }

    /**
     * How many more items still fit.
     */
    public function freeSpace(): int
    {
        return max(0, $this->capacity - $this->usedSpace());
    }

    /**
     * True when the bin has reached its capacity.
     */
    public function isFull(): bool
    {
        return $this->usedSpace() >= $this->capacity;
    }
}
