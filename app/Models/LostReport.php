<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * R1: Lost Item Report Model.
 *
 * Represents a student's lost item report including metadata, photo path,
 * and lifecycle tracking across 'searching', 'matched', and 'recovered'.
 */
class LostReport extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::updated(function (LostReport $report): void {
            if (! $report->wasChanged('status')) {
                return;
            }

            $oldStatus = $report->getOriginal('status');
            $newStatus = $report->status;

            AuditLog::record(
                AuditLog::EVENT_CLAIM_RESOLUTION,
                "Lost report #{$report->id} status changed from "
                    .(self::STATUSES[$oldStatus] ?? ucfirst($oldStatus)).' to '
                    .(self::STATUSES[$newStatus] ?? ucfirst($newStatus)).'.',
                $report,
                ['status' => $oldStatus],
                ['status' => $newStatus]
            );
        });
    }

    public const STATUS_SEARCHING = 'searching';

    public const STATUS_MATCHED = 'matched';

    public const STATUS_RECOVERED = 'recovered';

    public const STATUSES = [
        self::STATUS_SEARCHING => 'Searching',
        self::STATUS_MATCHED => 'Matched',
        self::STATUS_RECOVERED => 'Recovered',
    ];

    /**
     * Fallback categories used until R7 (Category management) is merged.
     */
    public const DEFAULT_CATEGORIES = [
        'electronics' => 'Electronics',
        'books' => 'Books & Stationery',
        'id-cards' => 'ID Cards & Documents',
        'accessories' => 'Accessories & Wallets',
        'clothes' => 'Clothing & Bags',
        'keys' => 'Keys',
        'other' => 'Other',
    ];

    /**
     * Fallback campus locations used as suggestions until R13 (Locations) is merged.
     */
    public const DEFAULT_LOCATIONS = [
        'Main Cafeteria',
        'Ayesha Abed Library',
        'Auditorium',
        'Main Campus',
        'Annex Building',
        'Rooftop Green Lawn',
        'Campus Courtyard',
    ];

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'item_name',
        'category',
        'description',
        'lost_date',
        'location',
        'photo_path',
        'status',
        'category_id',
        'building_id',
        'room_id',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'lost_date' => 'date',
    ];

    /**
     * Student who submitted the lost item report.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope reports to a specific owner.
     */
    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Apply search, status, and category filters from the index query string.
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

        return $query;
    }

    /**
     * Mark this lost item report as recovered.
     */
    public function markRecovered(): void
    {
        $this->update(['status' => self::STATUS_RECOVERED]);
    }

    /**
     * Resolve public URL for the uploaded photo if one exists.
     */
    public function getPhotoUrlAttribute(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }

        return Storage::disk('public')->url($this->photo_path);
    }

    /**
     * Human-readable label for the current status.
     */
    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    /**
     * CSS badge modifier class matching the report status.
     */
    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_MATCHED => 'badge-matched',
            self::STATUS_RECOVERED => 'badge-recovered',
            default => 'badge-searching',
        };
    }

    /**
     * Human-readable label for the item's category.
     */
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
            // Fall back safely when DB is unavailable or before R7 is migrated
        }

        return self::DEFAULT_CATEGORIES;
    }

    /**
     * Provide campus location suggestions, adopting R13's building/room tables if present.
     *
     * @return array<int, string>
     */
    public static function availableLocations(): array
    {
        try {
            if (Schema::hasTable('buildings')) {
                $hasRooms = Schema::hasTable('rooms');

                $query = \Illuminate\Support\Facades\DB::table('buildings')
                    ->orderBy('buildings.name');

                // When R13 rooms exist, suggest each specific room. Buildings
                // with no rooms still appear as a single building-level option.
                if ($hasRooms) {
                    $query->leftJoin('rooms', 'rooms.building_id', '=', 'buildings.id')
                        ->orderBy('rooms.floor')
                        ->orderBy('rooms.room_number');
                }

                $columns = $hasRooms
                    ? ['buildings.name as building', 'rooms.floor', 'rooms.room_number']
                    : ['buildings.name as building'];

                $locations = [];

                foreach ($query->get($columns) as $row) {
                    // The room code (e.g. 08A-10C) already contains the floor,
                    // so the building name plus the code is enough.
                    $locations[] = $hasRooms && $row->room_number !== null
                        ? $row->building.' - '.$row->room_number
                        : $row->building;
                }

                if (! empty($locations)) {
                    return array_values(array_unique($locations));
                }
            }
        } catch (\Throwable) {
            // Fall back safely before R13 is migrated
        }

        return self::DEFAULT_LOCATIONS;
    }
}
