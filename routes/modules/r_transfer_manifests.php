<?php

use App\Http\Controllers\TransferManifestController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:coordinator,security,admin'])->group(function () {
    Route::get('transfer-manifests', [TransferManifestController::class, 'index'])->name('transfer-manifests.index');
    Route::get('transfer-manifests/create', [TransferManifestController::class, 'create'])
        ->middleware('role:coordinator,admin')
        ->name('transfer-manifests.create');
    Route::post('transfer-manifests', [TransferManifestController::class, 'store'])
        ->middleware('role:coordinator,admin')
        ->name('transfer-manifests.store');
    Route::get('transfer-manifests/{transferManifest}', [TransferManifestController::class, 'show'])->name('transfer-manifests.show');
    Route::get('transfer-manifests/{transferManifest}/edit', [TransferManifestController::class, 'edit'])
        ->middleware('role:coordinator,admin')
        ->name('transfer-manifests.edit');
    Route::put('transfer-manifests/{transferManifest}', [TransferManifestController::class, 'update'])
        ->middleware('role:coordinator,admin')
        ->name('transfer-manifests.update');
    Route::patch('transfer-manifests/{transferManifest}', [TransferManifestController::class, 'update'])
        ->middleware('role:coordinator,admin')
        ->name('transfer-manifests.update.patch');
    Route::delete('transfer-manifests/{transferManifest}', [TransferManifestController::class, 'destroy'])
        ->middleware('role:coordinator,admin')
        ->name('transfer-manifests.destroy');
    Route::patch('transfer-manifests/{transferManifest}/submit', [TransferManifestController::class, 'submit'])
        ->middleware('role:coordinator,admin')
        ->name('transfer-manifests.submit');
    Route::patch('transfer-manifests/{transferManifest}/receive', [TransferManifestController::class, 'receive'])
        ->middleware('role:security,admin')
        ->name('transfer-manifests.receive');
    Route::patch('transfer-manifests/{transferManifest}/confirm-custody', [TransferManifestController::class, 'confirmCustody'])
        ->middleware('role:security,admin')
        ->name('transfer-manifests.confirm-custody');
});
