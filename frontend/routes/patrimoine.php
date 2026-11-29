<?php

use App\Http\Controllers\PatrimoineController;
use App\Http\Middleware\VerifierSessionApi;
use Illuminate\Support\Facades\Route;

Route::middleware(VerifierSessionApi::class)
    ->prefix('patrimoine')
    ->group(function () {
        Route::get('/{ressource}', [PatrimoineController::class, 'index'])
            ->whereIn('ressource', ['categories', 'localisations', 'biens'])
            ->name('patrimoine.index');

        Route::post('/{ressource}', [PatrimoineController::class, 'store'])
            ->whereIn('ressource', ['categories', 'localisations', 'biens'])
            ->name('patrimoine.store');

        Route::patch('/{ressource}/{id}', [PatrimoineController::class, 'update'])
            ->whereIn('ressource', ['categories', 'localisations', 'biens'])
            ->whereNumber('id')
            ->name('patrimoine.update');

        Route::delete('/{ressource}/{id}', [PatrimoineController::class, 'destroy'])
            ->whereIn('ressource', ['categories', 'localisations', 'biens'])
            ->whereNumber('id')
            ->name('patrimoine.destroy');
    });
