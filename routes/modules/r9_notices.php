<?php

use App\Http\Controllers\NoticeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Module R9: Campus Notice Board (Actor: Security Staff)
|--------------------------------------------------------------------------
|
| Loaded automatically by the glob loop in routes/web.php, so web.php does
| not need to change. Everyone logged in can read the board; only security
| staff and admins can publish, pin, edit, or delete notices.
|
*/

Route::middleware('auth')->group(function () {
    Route::get('notices', [NoticeController::class, 'index'])->name('notices.index');
});

Route::middleware(['auth', 'role:security,admin'])->group(function () {
    Route::get('notices/create', [NoticeController::class, 'create'])->name('notices.create');
    Route::post('notices', [NoticeController::class, 'store'])->name('notices.store');
    Route::get('notices/{notice}/edit', [NoticeController::class, 'edit'])->name('notices.edit');
    Route::put('notices/{notice}', [NoticeController::class, 'update'])->name('notices.update');
    Route::delete('notices/{notice}', [NoticeController::class, 'destroy'])->name('notices.destroy');
    Route::patch('notices/{notice}/pin', [NoticeController::class, 'pin'])->name('notices.pin');
});
