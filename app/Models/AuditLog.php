<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class AuditLog extends Model
{
    public const EVENT_POLICY_CHANGED = 'policy_changed';

    public const EVENT_ROLE_CHANGED = 'role_changed';

    public const EVENT_CLAIM_RESOLUTION = 'claim_resolution';

    public const EVENT_TYPES = [
        self::EVENT_POLICY_CHANGED => 'Policy changes',
        self::EVENT_ROLE_CHANGED => 'Role changes',
        self::EVENT_CLAIM_RESOLUTION => 'Claim resolutions',
    ];

    protected $fillable = [
        'actor_id',
        'event_type',
        'description',
        'subject_type',
        'subject_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Store a concise record of a successful system change.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public static function record(
        string $eventType,
        string $description,
        ?Model $subject = null,
        ?array $oldValues = null,
        ?array $newValues = null
    ): self {
        return static::create([
            'actor_id' => Auth::id(),
            'event_type' => $eventType,
            'description' => $description,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()->ip(),
            'user_agent' => mb_substr((string) request()->userAgent(), 0, 500),
        ]);
    }
}
