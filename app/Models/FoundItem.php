<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * R6: Found Item Model.
 *
 * Represents an item found on campus by a student or security staff member,
 * defaulting to 'available' ("available for claim") and optionally linked to
 * a matching LostReport (R1).
 */
class FoundItem extends Model
{
    use HasFactory;

    public const STATUS_AVAILABLE = 'available';
    public const STATUS_CLAIMED = 'claimed';
    public const STATUS_HANDED_OVER = 'handed_over';
    public const STATUS_DISPOSED = 'disposed';
    public const STATUS_IN_CLASS_CUSTODY = 'in_class_custody';
    public const STATUS_PENDING_CATEGORIZATION = 'pending_categorization';

    public const STATUSES = [
        self::STATUS_AVAILABLE => 'Available for Claim',
        self::STATUS_CLAIMED => 'Claimed',
        self::STATUS_HANDED_OVER => 'Handed Over',
        self::STATUS_DISPOSED => 'Disposed',
        self::STATUS_IN_CLASS_CUSTODY => 'In Class Custody',
        self::STATUS_PENDING_CATEGORIZATION => 'Pending Categorization',
    ];

    /**
     * Statuses editable directly within R6 CRUD forms.
     */
    public const MANAGEABLE_STATUSES = [
        self::STATUS_AVAILABLE => 'Available for Claim',
        self::STATUS_CLAIMED => 'Claimed',
        self::STATUS_HANDED_OVER => 'Handed Over',
    ];

    public const CONDITIONS = [
        'new' => 'Like New',
        'good' => 'Good',
        'fair' => 'Fair / Worn',
        'damaged' => 'Damaged',
    ];

    public const DEFAULT_CATEGORIES = [
        'electronics' => 'Electronics',
        'books' => 'Books & Stationery',
        'id-cards' => 'ID Cards & Documents',
        'accessories' => 'Accessories & Wallets',
        'clothes' => 'Clothing & Bags',
        'keys' => 'Keys',
        'other' => 'Other',
    ];

    public const DEFAULT_LOCATIONS = [
        'Main Cafeteria',
        'Library (Level 3)',
        'Auditorium',
        'UB2 Building',
        'UB6 Building',
        'Lecture Theatre 1',
        'Campus Courtyard',
    ];

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'reporter_id',
        'item_name',
        'category',
        'description',
        'item_condition',
        'found_date',
        'location',
        'photo_path',
        'status',
        'lost_report_id',
        'category_id',
        'building_id',
        'room_id',
        'storage_bin_id',
        'hold_expires_at',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'found_date' => 'date',
        'hold_expires_at' => 'date',
    ];

    /**
     * User (student or security staff) who registered the found item.
     */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    /**
     * Optional matching lost item report (R1).
     */
    public function lostReport(): BelongsTo
    {
        return $this->belongsTo(LostReport::class, 'lost_report_id');
    }

    /**
     * Claim requests submitted against this found item (R17).
     */
    public function claimRequests(): HasMany
    {
        return $this->hasMany(ClaimRequest::class);
    }

    /**
     * Scope to items currently available for claim.
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_AVAILABLE);
    }

    /**
     * Apply search, category, condition, status, and ownership filters.
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);
            $query->where(function (Builder $sub) use ($term) {
                $sub->where('item_name', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhere('location', 'like', "%{$term}%");
            });
        }

        if (! empty($filters['status']) && array_key_exists($filters['status'], self::STATUSES)) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['category']) && $filters['category'] !== 'all') {
            $query->where('category', $filters['category']);
        }

        if (! empty($filters['condition']) && array_key_exists($filters['condition'], self::CONDITIONS)) {
            $query->where('item_condition', $filters['condition']);
        }

        if (! empty($filters['mine']) && ! empty($filters['user_id'])) {
            $query->where('reporter_id', (int) $filters['user_id']);
        }

        return $query;
    }

    public function isAvailableForClaim(): bool
    {
        return $this->status === self::STATUS_AVAILABLE;
    }

    /**
     * Transition this found item's status to Available for Claim.
     */
    public function setAvailableForClaim(): void
    {
        $this->update(['status' => self::STATUS_AVAILABLE]);
    }

    public function markClaimed(): void
    {
        $this->update(['status' => self::STATUS_CLAIMED]);
    }

    /**
     * Derived attribute (/ daysHeld): number of days since the item was found.
     */
    public function getDaysHeldAttribute(): int
    {
        $referenceDate = $this->found_date ?? $this->created_at;

        return $referenceDate ? (int) $referenceDate->startOfDay()->diffInDays(now()->startOfDay()) : 0;
    }

    /**
     * Determine whether the 90-day security hold period has expired.
     */
    public function isHoldExpired(): bool
    {
        if ($this->hold_expires_at !== null) {
            return $this->hold_expires_at->isPast();
        }

        return $this->days_held >= 90;
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }

        return Storage::disk('public')->url($this->photo_path);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_AVAILABLE => 'fi-badge-available',
            self::STATUS_CLAIMED => 'fi-badge-claimed',
            self::STATUS_HANDED_OVER => 'fi-badge-handed-over',
            default => 'fi-badge-neutral',
        };
    }

    public function conditionLabel(): string
    {
        return self::CONDITIONS[$this->item_condition] ?? ucfirst($this->item_condition);
    }

    public function categoryLabel(): string
    {
        $categories = self::availableCategories();

        return $categories[$this->category] ?? ucfirst(str_replace('-', ' ', $this->category));
    }

    /**
     * Provide category options, seamlessly adopting R7's `categories` table if present.
     *
     * @return array<string, string>
     */
    public static function availableCategories(): array
    {
        try {
            if (Schema::hasTable('categories')) {
                $rows = DB::table('categories')
                    ->orderBy('name')
                    ->pluck('name')
                    ->mapWithKeys(fn ($name) => [\Illuminate\Support\Str::slug($name) => $name])
                    ->toArray();

                if (! empty($rows)) {
                    return $rows + self::DEFAULT_CATEGORIES;
                }
            }
        } catch (\Throwable) {
            // Fall back safely before R7 is migrated
        }

        return self::DEFAULT_CATEGORIES;
    }

    /**
     * Provide campus location suggestions, adopting R13's `buildings` table if present.
     *
     * @return array<int, string>
     */
    public static function availableLocations(): array
    {
        try {
            if (Schema::hasTable('buildings')) {
                $buildings = DB::table('buildings')
                    ->orderBy('name')
                    ->pluck('name')
                    ->toArray();

                if (! empty($buildings)) {
                    return $buildings;
                }
            }
        } catch (\Throwable) {
            // Fall back safely before R13 is migrated
        }

        return self::DEFAULT_LOCATIONS;
    }

    /**
     * Fetch open lost reports (R1) that can be linked to a found item.
     *
     * @return \Illuminate\Support\Collection<int, object>
     */
    public static function linkableLostReports()
    {
        try {
            if (Schema::hasTable('lost_reports')) {
                return DB::table('lost_reports')
                    ->whereIn('status', ['searching', 'matched'])
                    ->orderByDesc('created_at')
                    ->select('id', 'item_name', 'location', 'lost_date', 'status')
                    ->limit(50)
                    ->get();
            }
        } catch (\Throwable) {
            // Fall back safely if lost_reports table is not yet migrated
        }

        return collect();
    }
}
