<?php

use App\Http\Controllers\FoundItemController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Module R6: Found Items (Actors: Student, Security Staff)
|--------------------------------------------------------------------------
|
| Isolated route group for R6, auto-loaded by routes/web.php.
|
*/

Route::middleware(['auth', 'role:student,security'])->group(function () {
    Route::resource('found-items', FoundItemController::class);
});
