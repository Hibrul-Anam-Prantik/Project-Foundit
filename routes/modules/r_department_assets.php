<?php

use App\Http\Controllers\DepartmentAssetController;
use App\Http\Controllers\FoundPostController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:coordinator,admin'])->group(function () {
    Route::get('department-assets', [DepartmentAssetController::class, 'index'])->name('department-assets.index');
    Route::get('department-assets/create', [DepartmentAssetController::class, 'create'])->name('department-assets.create');
    Route::post('department-assets', [DepartmentAssetController::class, 'store'])->name('department-assets.store');
    Route::get('department-assets/{departmentAsset}', [DepartmentAssetController::class, 'show'])->name('department-assets.show');
    Route::get('department-assets/{departmentAsset}/edit', [DepartmentAssetController::class, 'edit'])->name('department-assets.edit');
    Route::put('department-assets/{departmentAsset}', [DepartmentAssetController::class, 'update'])->name('department-assets.update');
    Route::patch('department-assets/{departmentAsset}/flag-missing', [DepartmentAssetController::class, 'flagMissing'])
        ->name('department-assets.flag-missing');
    Route::patch('department-asset-matches/{match}/acknowledge', [DepartmentAssetController::class, 'acknowledgeMatch'])
        ->name('department-asset-matches.acknowledge');
});

Route::middleware('auth')->group(function () {
    Route::get('found-posts', [FoundPostController::class, 'index'])->name('found-posts.index');
    Route::get('found-posts/create', [FoundPostController::class, 'create'])
        ->middleware('not-banned')
        ->name('found-posts.create');
    Route::post('found-posts', [FoundPostController::class, 'store'])
        ->middleware('not-banned')
        ->name('found-posts.store');
    Route::get('found-posts/{foundPost}', [FoundPostController::class, 'show'])->name('found-posts.show');
});
