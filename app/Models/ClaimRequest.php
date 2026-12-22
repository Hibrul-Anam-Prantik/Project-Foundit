<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * R17: Claim Request Model.
 *
 * Represents a student's ownership claim against a FoundItem (R6),
 * including proof of ownership, review metadata, and lifecycle state
 * ('pending', 'approved', 'rejected', 'cancelled').
 */
class ClaimRequest extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::updated(function (self $claim) {
            if (! $claim->wasChanged('status') || ! in_array($claim->status, [self::STATUS_APPROVED, self::STATUS_REJECTED], true)) {
                return;
            }

            $message = "Claim #{$claim->id} was {$claim->status}.";
            AuditLog::record(AuditLog::EVENT_CLAIM_RESOLUTION, $message, $claim,
                ['status' => $claim->getOriginal('status')], ['status' => $claim->status]);
            NotificationPreference::alert($claim->claimant_id, 'email_on_claim_update', $message, route('claims.show', $claim));
        });
    }

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending Review',
        self::STATUS_APPROVED => 'Approved',
        self::STATUS_REJECTED => 'Rejected',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'found_item_id',
        'claimant_id',
        'reviewed_by',
        'proof_description',
        'proof_file_path',
        'status',
        'review_notes',
        'reviewed_at',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    /**
     * The found item being claimed.
     */
    public function foundItem(): BelongsTo
    {
        return $this->belongsTo(FoundItem::class);
    }

    /**
     * Student who submitted the claim.
     */
    public function claimant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimant_id');
    }

    /**
     * Security staff member who approved or rejected the claim.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopeForClaimant(Builder $query, int $userId): Builder
    {
        return $query->where('claimant_id', $userId);
    }

    /**
     * Filter claims by status or item/claimant keyword.
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        if (! empty($filters['status']) && array_key_exists($filters['status'], self::STATUSES)) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $query->where(function (Builder $sub) use ($term) {
                $sub->where('proof_description', 'like', "%{$term}%")
                    ->orWhereHas('foundItem', function (Builder $itemQuery) use ($term) {
                        $itemQuery->where('item_name', 'like', "%{$term}%")
                            ->orWhere('location', 'like', "%{$term}%");
                    })
                    ->orWhereHas('claimant', function (Builder $userQuery) use ($term) {
                        $userQuery->where('name', 'like', "%{$term}%")
                            ->orWhere('student_id', 'like', "%{$term}%")
                            ->orWhere('email', 'like', "%{$term}%");
                    });
            });
        }

        return $query;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function getProofFileUrlAttribute(): ?string
    {
        if (! $this->proof_file_path) {
            return null;
        }

        return Storage::disk('public')->url($this->proof_file_path);
    }

    public function isProofImage(): bool
    {
        if (! $this->proof_file_path) {
            return false;
        }

        $ext = strtolower(pathinfo($this->proof_file_path, PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_APPROVED => 'cl-badge-approved',
            self::STATUS_REJECTED => 'cl-badge-rejected',
            self::STATUS_CANCELLED => 'cl-badge-cancelled',
            default => 'cl-badge-pending',
        };
    }
}
