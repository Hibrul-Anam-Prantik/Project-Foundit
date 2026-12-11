<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * R10: Bounty Pledge Model.
 *
 * Represents a student's reward pledge (pledge only, no payment gateway)
 * attached to a LostReport (R1) and displayed on the public Bounty Board.
 */
class BountyPledge extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_FULFILLED = 'fulfilled';
    public const STATUS_WITHDRAWN = 'withdrawn';

    public const STATUSES = [
        self::STATUS_ACTIVE => 'Active Pledge',
        self::STATUS_FULFILLED => 'Fulfilled',
        self::STATUS_WITHDRAWN => 'Withdrawn',
    ];

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'lost_report_id',
        'amount',
        'currency',
        'message',
        'status',
        'pledged_at',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'amount' => 'decimal:2',
        'pledged_at' => 'datetime',
    ];

    /**
     * Student who offered the reward pledge.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Lost item report this pledge is offered for (R1).
     */
    public function lostReport(): BelongsTo
    {
        return $this->belongsTo(LostReport::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Filter bounty board pledges by search keyword, status, or ownership.
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $query->where(function (Builder $sub) use ($term) {
                $sub->where('message', 'like', "%{$term}%")
                    ->orWhereHas('lostReport', function (Builder $reportQuery) use ($term) {
                        $reportQuery->where('item_name', 'like', "%{$term}%")
                            ->orWhere('location', 'like', "%{$term}%");
                    });
            });
        }

        if (! empty($filters['status']) && array_key_exists($filters['status'], self::STATUSES)) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['mine']) && ! empty($filters['user_id'])) {
            $query->where('user_id', (int) $filters['user_id']);
        }

        return $query;
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Withdraw an active pledge (matches + withdraw() in class diagram).
     */
    public function withdraw(): void
    {
        $this->update(['status' => self::STATUS_WITHDRAWN]);
    }

    public function formattedAmount(): string
    {
        return ($this->currency ?: 'BDT') . ' ' . number_format((float) $this->amount, 2);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE => 'bp-badge-active',
            self::STATUS_FULFILLED => 'bp-badge-fulfilled',
            default => 'bp-badge-withdrawn',
        };
    }

    /**
     * Fetch lost reports eligible for bounty pledges (owned by the student, or all open reports).
     *
     * @return \Illuminate\Support\Collection<int, object>
     */
    public static function availableLostReportsForUser(int $userId)
    {
        try {
            if (Schema::hasTable('lost_reports')) {
                return DB::table('lost_reports')
                    ->where('user_id', $userId)
                    ->whereIn('status', ['searching', 'matched'])
                    ->orderByDesc('created_at')
                    ->select('id', 'item_name', 'location', 'lost_date', 'status')
                    ->get();
            }
        } catch (\Throwable) {
            // Fall back safely if lost_reports table is not yet migrated
        }

        return collect();
    }
}
