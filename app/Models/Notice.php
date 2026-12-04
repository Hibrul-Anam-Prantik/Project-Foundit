<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * R9: Campus Notice Board.
 *
 * A notice is a short announcement published by security staff. Pinned
 * notices are urgent and always appear above the normal notices.
 */
class Notice extends Model
{
    use HasFactory;

    /**
     * Columns Eloquent may fill from the form.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'posted_by_id',
        'title',
        'body',
        'is_pinned',
        'posted_at',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'is_pinned' => 'boolean',
        'posted_at' => 'datetime',
    ];

    /**
     * The security/admin user who published this notice.
     */
    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by_id');
    }

    /**
     * Pinned notices first, then the newest notice.
     */
    public function scopePinnedFirst(Builder $query): Builder
    {
        return $query->orderByDesc('is_pinned')->orderByDesc('posted_at');
    }

    /**
     * Apply the board's search box and "pinned only" filter.
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        if (! empty($filters['search'])) {
            $term = trim((string) $filters['search']);

            $query->where(function (Builder $sub) use ($term) {
                $sub->where('title', 'like', "%{$term}%")
                    ->orWhere('body', 'like', "%{$term}%");
            });
        }

        if (($filters['filter'] ?? '') === 'pinned') {
            $query->where('is_pinned', true);
        }

        return $query;
    }
}
