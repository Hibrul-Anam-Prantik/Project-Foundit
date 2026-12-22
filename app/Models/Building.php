<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * R13: a campus building that contains rooms.
 */
class Building extends Model
{
    use HasFactory;

    /**
     * Columns Eloquent may fill from the seeder.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
    ];

    /**
     * Rooms inside this building.
     */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }
}
