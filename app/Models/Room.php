<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * R13: a specific room on a floor of a building.
 */
class Room extends Model
{
    use HasFactory;

    /**
     * Columns Eloquent may fill from the admin form.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'building_id',
        'room_number',
        'floor',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'floor' => 'integer',
    ];

    /**
     * The building this room belongs to.
     */
    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    /**
     * The campus label shown in lists, e.g. "08A-10C" or "Main Cafeteria".
     *
     * Room codes already contain the floor, so repeating "Floor 8 - Room"
     * in front of them would just make the list harder to scan.
     */
    public function label(): string
    {
        return $this->room_number;
    }
}
