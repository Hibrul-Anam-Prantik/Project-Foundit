<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FoundPost extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';

    public const STATUS_DEPARTMENT_ALERTED = 'department_alerted';

    protected $fillable = [
        'posted_by_id',
        'item_name',
        'category',
        'description',
        'found_date',
        'location',
        'status',
    ];

    protected $casts = [
        'found_date' => 'date',
    ];

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by_id');
    }

    public function departmentMatches(): HasMany
    {
        return $this->hasMany(DepartmentAssetMatch::class);
    }
}
