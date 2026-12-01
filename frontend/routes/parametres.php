<?php

use App\Http\Controllers\ParametresController;
use Illuminate\Support\Facades\Route;

Route::get('/parametres', [ParametresController::class, 'index'])
    ->name('parametres');

Route::post('/parametres/profil', [ParametresController::class, 'mettreAJourProfil'])
    ->name('parametres.profil');

Route::post('/parametres/mot-de-passe', [ParametresController::class, 'changerMotDePasse'])
    ->name('parametres.mot-de-passe');
