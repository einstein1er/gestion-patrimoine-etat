<?php

use App\Http\Controllers\AffectationRegionaleController;
use Illuminate\Support\Facades\Route;

Route::middleware('verifier.token')->group(function () {
    Route::get('/affectations', [
        AffectationRegionaleController::class, 'index',
    ]);

    Route::post('/affectations', [
        AffectationRegionaleController::class, 'store',
    ]);

    Route::patch('/affectations/{id}/terminer', [
        AffectationRegionaleController::class, 'terminer',
    ])->whereNumber('id');
});
