<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * R20: one coordinator shift in the roster (see the ShiftRoster class
 * in the class diagram).
 */
class ShiftRoster extends Model
{
    use HasFactory;

    /**
     * Columns Eloquent may fill from the form.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'coordinator_id',
        'shift_date',
        'start_time',
        'end_time',
    ];

    /**
     * Cast the date so Blade can call ->format() on it.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'shift_date' => 'date',
    ];

    /**
     * The coordinator (a user with the coordinator role) taking this shift.
     */
    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coordinator_id');
    }

    /**
     * "09:00" -> "09:00 AM", used on the roster table.
     */
    public function startLabel(): string
    {
        return Carbon::parse($this->start_time)->format('h:i A');
    }

    /**
     * "11:00" -> "11:00 AM".
     */
    public function endLabel(): string
    {
        return Carbon::parse($this->end_time)->format('h:i A');
    }
}
