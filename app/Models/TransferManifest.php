<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransferManifest extends Model
{
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUSES = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_SUBMITTED => 'Submitted',
        self::STATUS_RECEIVED => 'Received',
        self::STATUS_CONFIRMED => 'Custody Confirmed',
    ];

    protected $fillable = [
        'manifest_number',
        'coordinator_id',
        'security_staff_id',
        'class_name',
        'security_desk',
        'notes',
        'status',
        'submitted_at',
        'received_at',
        'custody_confirmed_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'received_at' => 'datetime',
        'custody_confirmed_at' => 'datetime',
    ];

    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coordinator_id');
    }

    public function securityStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'security_staff_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(TransferManifestItem::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }
}
