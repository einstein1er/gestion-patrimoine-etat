<?php

use App\Http\Controllers\AffectationController;
use App\Http\Middleware\VerifierSessionApi;
use Illuminate\Support\Facades\Route;

Route::middleware(VerifierSessionApi::class)->group(function () {
    Route::get('/affectations', [AffectationController::class, 'index'])
        ->name('affectations.index');

    Route::post('/affectations', [AffectationController::class, 'store'])
        ->name('affectations.store');

    Route::patch('/affectations/{id}/terminer', [
        AffectationController::class, 'terminer',
    ])->whereNumber('id')->name('affectations.terminer');
});
