<?php

use App\Http\Controllers\LostReportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Module R1: Lost Item Reports (Actor: Student)
|--------------------------------------------------------------------------
|
| Isolated route group for R1. Teammates should create separate files in
| routes/modules/ (e.g., r6_found_items.php) to avoid Git merge conflicts.
|
*/

Route::middleware(['auth', 'role:student'])->group(function () {
    Route::get('lost-reports/create', [LostReportController::class, 'create'])
        ->middleware('not-banned')
        ->name('lost-reports.create');
    Route::post('lost-reports', [LostReportController::class, 'store'])
        ->middleware('not-banned')
        ->name('lost-reports.store');
    Route::resource('lost-reports', LostReportController::class)->except(['create', 'store']);
    Route::patch('lost-reports/{lost_report}/status', [LostReportController::class, 'updateStatus'])
        ->name('lost-reports.update-status');
});
