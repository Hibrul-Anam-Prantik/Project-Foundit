<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * R12: Notification Preference Model.
 *
 * Stores per-student email alert preferences for item matches
 * and claim status updates.
 */
class NotificationPreference extends Model
{
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'email_on_match',
        'email_on_claim_update',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'email_on_match' => 'boolean',
        'email_on_claim_update' => 'boolean',
    ];

    public static function alert(int $userId, string $preference, string $message, string $url): void
    {
        \Illuminate\Support\Facades\DB::afterCommit(function () use ($userId, $preference, $message, $url) {
            try {
                if (self::forUser($userId)->$preference) {
                    User::find($userId)?->notify(new \App\Notifications\StudentAlert($message, $url));
                }
            } catch (\Throwable $exception) {
                // A mail outage must not undo a completed claim decision.
                report($exception);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Retrieve or initialize default preferences for a given user without editing User.php.
     */
    public static function forUser(int $userId): self
    {
        return self::firstOrCreate(
            ['user_id' => $userId],
            [
                'email_on_match' => true,
                'email_on_claim_update' => true,
            ]
        );
    }
}
