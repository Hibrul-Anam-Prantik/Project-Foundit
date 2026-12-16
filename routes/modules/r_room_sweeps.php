<?php

use App\Http\Controllers\RoomSweepController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:coordinator,admin'])->group(function () {
    Route::get('sweeps', [RoomSweepController::class, 'index'])->name('sweeps.index');
    Route::get('sweeps/create', [RoomSweepController::class, 'create'])->name('sweeps.create');
    Route::post('sweeps', [RoomSweepController::class, 'store'])->name('sweeps.store');
    Route::get('sweeps/{sweep}', [RoomSweepController::class, 'show'])->name('sweeps.show');
    Route::get('sweeps/{sweep}/edit', [RoomSweepController::class, 'edit'])->name('sweeps.edit');
    Route::put('sweeps/{sweep}', [RoomSweepController::class, 'update'])->name('sweeps.update');
});
