<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EquipeController;
use App\Http\Middleware\VerifierSessionApi;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('connexion');
});

Route::get('/connexion', [AuthController::class, 'formulaire'])
    ->name('connexion');

Route::post('/connexion', [AuthController::class, 'connexion'])
    ->middleware('throttle:10,1')
    ->name('connexion.post');

Route::post('/deconnexion', [AuthController::class, 'deconnexion'])
    ->name('deconnexion');

Route::middleware(VerifierSessionApi::class)->group(function () {
    Route::get('/tableau-de-bord', [DashboardController::class, 'index'])
        ->name('tableau-de-bord');

    Route::get('/equipes', [EquipeController::class, 'index'])
        ->name('equipes.index');

    Route::post('/equipes', [EquipeController::class, 'store'])
        ->name('equipes.store');

    Route::patch('/equipes/{id}/statut', [EquipeController::class, 'statut'])
        ->whereNumber('id')
        ->name('equipes.statut');
});

require __DIR__.'/patrimoine.php';

require __DIR__.'/affectations.php';

require __DIR__.'/maintenances.php';

require __DIR__.'/maintenance-reprise.php';

require __DIR__.'/notifications.php';

require __DIR__.'/parametres.php';
