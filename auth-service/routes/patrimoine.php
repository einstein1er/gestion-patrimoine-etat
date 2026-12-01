<?php

use App\Http\Controllers\PersonnelPatrimoineController;
use App\Http\Middleware\VerifierCompteActif;
use Illuminate\Support\Facades\Route;

Route::middleware([
    'auth:sanctum',
    VerifierCompteActif::class,
])->group(function () {
    Route::get('/regions-patrimoine', [
        PersonnelPatrimoineController::class, 'regions',
    ]);

    Route::get('/personnel-patrimoine', [
        PersonnelPatrimoineController::class, 'personnel',
    ]);
});
