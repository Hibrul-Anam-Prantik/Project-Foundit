<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BanRecord extends Model
{
    use HasFactory;

    public const DURATIONS = [
        1 => '1 day',
        7 => '7 days',
        30 => '30 days',
        90 => '90 days',
        'permanent' => 'Permanent',
    ];

    protected $fillable = [
        'user_id',
        'created_by_id',
        'reason',
        'duration_days',
        'starts_at',
        'expires_at',
    ];

    protected $casts = [
        'duration_days' => 'integer',
        'starts_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function scopeActive(Builder $query, $at = null): Builder
    {
        $at ??= now();

        return $query->where('starts_at', '<=', $at)
            ->where(function (Builder $query) use ($at) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', $at);
            });
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->starts_at->lte(now())
            && ($this->expires_at === null || $this->expires_at->gt(now()));
    }

    public function durationLabel(): string
    {
        return $this->duration_days === null
            ? self::DURATIONS['permanent']
            : (self::DURATIONS[$this->duration_days] ?? "{$this->duration_days} days");
    }
}
