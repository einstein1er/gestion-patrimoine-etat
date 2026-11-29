<?php

use App\Http\Controllers\NotificationController;
use App\Http\Middleware\SessionTokenPresent;
use App\Http\Middleware\VerifierSessionApi;
use Illuminate\Support\Facades\Route;

Route::middleware(SessionTokenPresent::class)->group(function () {
    Route::get('/notifications/flux', [NotificationController::class, 'flux'])
        ->name('notifications.flux');

    Route::patch('/notifications/{id}/lire', [NotificationController::class, 'lire'])
        ->whereUuid('id')
        ->name('notifications.lire');
});

Route::middleware(VerifierSessionApi::class)->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');

    Route::get('/journal', [NotificationController::class, 'journal'])
        ->name('journal.index');
});
