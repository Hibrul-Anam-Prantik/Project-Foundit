<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Module R12: Student Profile & Notifications (Actor: Student)
|--------------------------------------------------------------------------
|
| Isolated route group for R12, auto-loaded by routes/web.php.
|
*/

Route::middleware(['auth', 'role:student'])->group(function () {
    Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('profile/history', [ProfileController::class, 'history'])->name('profile.history');
    Route::get('profile/notifications', [ProfileController::class, 'notifications'])->name('profile.notifications');
    Route::put('profile/notifications', [ProfileController::class, 'updateNotifications'])
        ->name('profile.notifications.update');
});
