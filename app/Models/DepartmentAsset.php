<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DepartmentAsset extends Model
{
    use HasFactory;

    public const STATUS_REGISTERED = 'registered';

    public const STATUS_MISSING = 'missing';

    public const STATUS_RECOVERED = 'recovered';

    public const STATUSES = [
        self::STATUS_REGISTERED => 'Registered',
        self::STATUS_MISSING => 'Missing',
        self::STATUS_RECOVERED => 'Recovered',
    ];

    protected $fillable = [
        'registered_by_id',
        'department',
        'item_name',
        'category',
        'asset_tag',
        'description',
        'location',
        'status',
    ];

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by_id');
    }

    public function matches(): HasMany
    {
        return $this->hasMany(DepartmentAssetMatch::class);
    }

    public function scopeForDepartment(Builder $query, string $department): Builder
    {
        return $query->where('department', $department);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }
}
