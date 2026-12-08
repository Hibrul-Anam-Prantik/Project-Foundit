<?php

use App\Http\Controllers\CategoryController;
use Illuminate\Support\Facades\Route;

/*
 * R7 Categories: generates index/create/store/edit/update/destroy routes.
 * show() is excluded because R7 has no category detail page.
 * Loaded automatically by the glob loop in routes/web.php.
 */
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::resource('categories', CategoryController::class)->except(['show']);
});
