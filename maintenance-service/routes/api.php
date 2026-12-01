<?php

use App\Http\Controllers\InterventionRegionaleController;
use Illuminate\Support\Facades\Route;

Route::get('/sante', fn () => response()->json([
    'service' => 'maintenance',
    'statut' => 'ok',
]));

Route::middleware('verifier.token')->group(function () {
    Route::get('/interventions', [
        InterventionRegionaleController::class, 'index',
    ]);

    Route::post('/interventions', [
        InterventionRegionaleController::class, 'store',
    ]);

    Route::patch('/interventions/{id}/statut', [
        InterventionRegionaleController::class, 'statut',
    ])->whereNumber('id');

    Route::patch('/interventions/{id}/reprendre', [
        InterventionRegionaleController::class, 'reprendre',
    ])->whereNumber('id');
});

require __DIR__.'/audit.php';
