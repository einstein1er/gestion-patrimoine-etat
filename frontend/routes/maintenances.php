<?php

use App\Http\Controllers\MaintenanceController;
use App\Http\Middleware\VerifierSessionApi;
use Illuminate\Support\Facades\Route;

Route::middleware(VerifierSessionApi::class)->group(function () {
    Route::get('/maintenances', [MaintenanceController::class, 'index'])
        ->name('maintenances.index');

    Route::post('/maintenances', [MaintenanceController::class, 'store'])
        ->name('maintenances.store');

    Route::patch('/maintenances/{id}/statut', [
        MaintenanceController::class, 'statut',
    ])->whereNumber('id')->name('maintenances.statut');
});
