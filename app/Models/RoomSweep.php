<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RoomSweep extends Model
{
    use HasFactory;

    protected $fillable = [
        'coordinator_id',
        'class_name',
        'room_name',
        'swept_at',
        'notes',
    ];

    protected $casts = [
        'swept_at' => 'datetime',
    ];

    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function foundItems(): HasMany
    {
        return $this->hasMany(SweepItem::class);
    }

    public function scopeForCoordinator(Builder $query, int $coordinatorId): Builder
    {
        return $query->where('coordinator_id', $coordinatorId);
    }
}
