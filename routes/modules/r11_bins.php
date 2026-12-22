<?php

use App\Http\Controllers\StorageBinController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Module R11: Physical Inventory Bins (Actor: Security Staff)
|--------------------------------------------------------------------------
|
| Loaded automatically by the glob loop in routes/web.php, so web.php does
| not need to change. Security staff and admins can manage bins and the
| items inside them. `bins/create` is declared before `bins/{bin}` so the
| word "create" is not treated as a bin id.
|
*/

Route::middleware(['auth', 'role:security,admin'])->group(function () {
    // The bin list shows every bin with its occupancy.
    Route::get('bins', [StorageBinController::class, 'index'])
        ->name('bins.index');

    Route::get('bins/create', [StorageBinController::class, 'create'])
        ->name('bins.create');
    Route::post('bins', [StorageBinController::class, 'store'])
        ->name('bins.store');

    // One bin, with its items and the "add item" form.
    Route::get('bins/{bin}', [StorageBinController::class, 'show'])
        ->name('bins.show');
    Route::get('bins/{bin}/edit', [StorageBinController::class, 'edit'])
        ->name('bins.edit');
    Route::put('bins/{bin}', [StorageBinController::class, 'update'])
        ->name('bins.update');
    Route::delete('bins/{bin}', [StorageBinController::class, 'destroy'])
        ->name('bins.destroy');

    // Items live inside their bin, so both routes include the bin.
    Route::post('bins/{bin}/items', [StorageBinController::class, 'storeItem'])
        ->name('bins.items.store');
    Route::delete('bins/{bin}/items/{item}', [StorageBinController::class, 'destroyItem'])
        ->name('bins.items.destroy');
});
