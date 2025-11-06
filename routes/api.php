<?php

use App\Http\Controllers\Settings\SettingsController;
use Illuminate\Support\Facades\Route;

Route::prefix('settings')->name('settings.')->group(function () {
    Route::get('/', [SettingsController::class, 'index'])->name('index');
    Route::post('/', [SettingsController::class, 'store'])->name('store');
    Route::get('{setting:key}', [SettingsController::class, 'show'])->name('show');
    Route::match(['put', 'patch'], '{setting:key}', [SettingsController::class, 'update'])->name('update');
    Route::delete('{setting:key}', [SettingsController::class, 'destroy'])->name('destroy');
})->middleware('auth');
