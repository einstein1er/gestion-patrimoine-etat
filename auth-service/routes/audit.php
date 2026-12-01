<?php

use App\Http\Controllers\AuditTransportController;
use Illuminate\Support\Facades\Route;

Route::get('/interne/audit/lots', [AuditTransportController::class, 'lots']);
Route::post('/interne/audit/acquitter', [AuditTransportController::class, 'acquitter']);
