<?php

use App\Http\Controllers\LocationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Module R13: Campus Locations (Actor: System Admin)
|--------------------------------------------------------------------------
|
| Loaded automatically by the glob loop in routes/web.php, so web.php does
| not need to change. Buildings are fixed demo data (see R13LocationSeeder);
| admins only manage the rooms inside them. R1 can read these records to
| offer real location choices on lost item reports.
|
*/

Route::middleware(['auth', 'role:admin'])->group(function () {
    // The Locations page lists every building and its rooms.
    Route::get('locations', [LocationController::class, 'index'])
        ->name('locations.index');

    // Adding a room starts from the Locations page, where the form asks
    // which building the room belongs to.
    Route::get('locations/rooms/create', [LocationController::class, 'createRoom'])
        ->name('locations.rooms.create');
    Route::post('locations/rooms', [LocationController::class, 'storeRoom'])
        ->name('locations.rooms.store');

    // A single room is edited or deleted through its parent building.
    Route::get('locations/{building}/rooms/{room}/edit', [LocationController::class, 'editRoom'])
        ->name('locations.rooms.edit');
    Route::put('locations/{building}/rooms/{room}', [LocationController::class, 'updateRoom'])
        ->name('locations.rooms.update');
    Route::delete('locations/{building}/rooms/{room}', [LocationController::class, 'destroyRoom'])
        ->name('locations.rooms.destroy');
});
