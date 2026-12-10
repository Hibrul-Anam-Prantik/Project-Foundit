<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * R11: a single found item stored inside a StorageBin.
 */
class BinItem extends Model
{
    use HasFactory;

    /**
     * Columns Eloquent may fill from the "add item" form.
     * storage_bin_id is set by the relationship, not by the user.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'item_name',
        'note',
    ];

    /**
     * The bin this item is stored in.
     */
    public function bin(): BelongsTo
    {
        return $this->belongsTo(StorageBin::class, 'storage_bin_id');
    }
}
