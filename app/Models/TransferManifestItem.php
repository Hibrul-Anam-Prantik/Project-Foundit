<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransferManifestItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'transfer_manifest_id',
        'lost_report_id',
        'found_item_id',
        'item_name',
        'category',
        'quantity',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    public function manifest(): BelongsTo
    {
        return $this->belongsTo(TransferManifest::class, 'transfer_manifest_id');
    }

    public function lostReport(): BelongsTo
    {
        return $this->belongsTo(LostReport::class);
    }

    public function foundItem(): BelongsTo
    {
        return $this->belongsTo(FoundItem::class);
    }
}
