<?php

use App\Http\Controllers\EquipeController;
use App\Http\Middleware\VerifierCompteActif;
use Illuminate\Support\Facades\Route;

Route::middleware([
    'auth:sanctum',
    VerifierCompteActif::class,
])->group(function () {
    Route::get('/regions', [EquipeController::class, 'regions']);

    Route::get('/utilisateurs', [EquipeController::class, 'index']);

    Route::post('/utilisateurs', [EquipeController::class, 'store'])
        ->middleware('throttle:30,1');

    Route::patch('/utilisateurs/{id}/statut', [
        EquipeController::class,
        'statut',
    ])->whereNumber('id');
});
