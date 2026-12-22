<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SweepItem extends Model
{
    use HasFactory;

    public const STATUS_IN_CLASS = 'in_class';

    public const STATUS_TRANSFERRED = 'transferred';

    public const STATUSES = [
        self::STATUS_IN_CLASS => 'Held in class',
        self::STATUS_TRANSFERRED => 'Transferred to security',
    ];

    protected $fillable = [
        'room_sweep_id',
        'item_name',
        'category',
        'description',
        'status',
        'transferred_at',
    ];

    protected $casts = [
        'transferred_at' => 'datetime',
    ];

    public function roomSweep(): BelongsTo
    {
        return $this->belongsTo(RoomSweep::class);
    }

    public function transferManifestItem(): HasOne
    {
        return $this->hasOne(TransferManifestItem::class, 'found_item_id');
    }

    public function scopeInClass(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_IN_CLASS);
    }
}
