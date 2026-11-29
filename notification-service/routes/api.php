<?php

use App\Http\Controllers\CentreNotificationsController;
use Illuminate\Support\Facades\Route;

Route::get('/sante', fn () => response()->json([
    'service' => 'notification',
    'statut' => 'ok',
]));

Route::middleware('verifier.token')->group(function () {
    Route::get('/notifications', [
        CentreNotificationsController::class, 'notifications',
    ]);

    Route::patch('/notifications/{id}/lire', [
        CentreNotificationsController::class, 'lire',
    ])->whereUuid('id');

    Route::get('/journal', [
        CentreNotificationsController::class, 'journal',
    ]);
});
