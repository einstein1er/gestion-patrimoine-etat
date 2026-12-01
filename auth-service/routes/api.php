<?php

use App\Http\Controllers\AuthController;
use App\Http\Middleware\VerifierCompteActif;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/connexion', [AuthController::class, 'login'])
    ->middleware('throttle:10,1');

Route::middleware([
    'auth:sanctum',
    VerifierCompteActif::class,
])->group(function () {
    Route::get('/profil', [AuthController::class, 'profil']);

    Route::post('/deconnexion', [AuthController::class, 'logout']);

    Route::get('/verifier-token', function (Request $request) {
        $utilisateur = $request->user();

        return response()->json([
            'utilisateur_id' => $utilisateur->id,
            'nom' => $utilisateur->nom,
            'prenom' => $utilisateur->prenom,
            'email' => $utilisateur->email,
            'role' => $utilisateur->role,
            'region_id' => $utilisateur->region_id,
            'actif' => (bool) $utilisateur->actif,
        ]);
    });
});

require __DIR__.'/equipes.php';

require __DIR__.'/patrimoine.php';

require __DIR__.'/audit.php';

Route::middleware([
    'auth:sanctum',
    VerifierCompteActif::class,
])->group(function () {
    Route::put('/profil', [App\Http\Controllers\ProfilController::class, 'updateProfil']);
    Route::post('/mot-de-passe', [App\Http\Controllers\ProfilController::class, 'changerMotDePasse']);
});
