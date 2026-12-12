<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DepartmentAssetMatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'department_asset_id',
        'found_post_id',
        'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(DepartmentAsset::class, 'department_asset_id');
    }

    public function foundPost(): BelongsTo
    {
        return $this->belongsTo(FoundPost::class);
    }
}
