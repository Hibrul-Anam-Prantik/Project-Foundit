<?php

use App\Http\Controllers\ClaimRequestController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Module R17: Claim Requests (Actors: Student, Security Staff)
|--------------------------------------------------------------------------
|
| Isolated route group for R17, auto-loaded by routes/web.php.
|
*/

Route::middleware(['auth', 'role:student'])->group(function () {
    Route::get('claims/create', [ClaimRequestController::class, 'create'])->middleware('not-banned')->name('claims.create');
    Route::post('claims', [ClaimRequestController::class, 'store'])->middleware('not-banned')->name('claims.store');
    Route::get('claims/{claim}/edit', [ClaimRequestController::class, 'edit'])->name('claims.edit');
    Route::put('claims/{claim}', [ClaimRequestController::class, 'update'])->name('claims.update');
    Route::patch('claims/{claim}/cancel', [ClaimRequestController::class, 'cancel'])->name('claims.cancel');
});

Route::middleware(['auth', 'role:student,security'])->group(function () {
    Route::get('claims', [ClaimRequestController::class, 'index'])->name('claims.index');
    Route::get('claims/{claim}', [ClaimRequestController::class, 'show'])
        ->whereNumber('claim')
        ->name('claims.show');
});

Route::middleware(['auth', 'role:security'])->group(function () {
    Route::patch('claims/{claim}/approve', [ClaimRequestController::class, 'approve'])->name('claims.approve');
    Route::patch('claims/{claim}/reject', [ClaimRequestController::class, 'reject'])->name('claims.reject');
});
