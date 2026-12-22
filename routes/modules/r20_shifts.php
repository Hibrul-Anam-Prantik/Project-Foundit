<?php

use App\Http\Controllers\ShiftRosterController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Module R20: Coordinator Shift Roster
|--------------------------------------------------------------------------
|
| Loaded automatically by the glob loop in routes/web.php, so web.php does
| not need to change.
|
| - System admins can manage every shift.
| - Class coordinators can create, view, edit and delete only their own
|   shifts (ownership is checked in the controller).
| - Every other role is blocked with 403.
|
*/

Route::middleware(['auth', 'role:coordinator,admin'])->group(function () {
    Route::get('shifts', [ShiftRosterController::class, 'index'])
        ->name('shifts.index');

    Route::get('shifts/create', [ShiftRosterController::class, 'create'])
        ->name('shifts.create');
    Route::post('shifts', [ShiftRosterController::class, 'store'])
        ->name('shifts.store');

    // Used by the Add/Edit form to label coordinators Available/Busy.
    Route::get('shifts/availability', [ShiftRosterController::class, 'availability'])
        ->name('shifts.availability');

    Route::get('shifts/{shift}/edit', [ShiftRosterController::class, 'edit'])
        ->name('shifts.edit');
    Route::put('shifts/{shift}', [ShiftRosterController::class, 'update'])
        ->name('shifts.update');
    Route::delete('shifts/{shift}', [ShiftRosterController::class, 'destroy'])
        ->name('shifts.destroy');
});
