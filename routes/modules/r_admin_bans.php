<?php

use App\Http\Controllers\BanController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('bans', [BanController::class, 'index'])->name('bans.index');
    Route::get('bans/create', [BanController::class, 'create'])->name('bans.create');
    Route::post('bans', [BanController::class, 'store'])->name('bans.store');
    Route::get('bans/{ban}/edit', [BanController::class, 'edit'])->name('bans.edit');
    Route::put('bans/{ban}', [BanController::class, 'update'])->name('bans.update');
    Route::delete('bans/{ban}', [BanController::class, 'destroy'])->name('bans.destroy');
});
