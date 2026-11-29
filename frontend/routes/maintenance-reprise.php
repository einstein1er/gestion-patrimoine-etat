<?php

use App\Http\Controllers\MaintenanceController;
use App\Http\Middleware\VerifierSessionApi;
use Illuminate\Support\Facades\Route;

Route::middleware(VerifierSessionApi::class)
    ->patch('/maintenances/{id}/reprendre', [
        MaintenanceController::class, 'reprendre',
    ])
    ->whereNumber('id')
    ->name('maintenances.reprendre');
