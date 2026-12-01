<?php

use App\Http\Controllers\PatrimoineRegionalController;
use Illuminate\Support\Facades\Route;

Route::get('/sante', fn () => response()->json([
    'service' => 'patrimoine',
    'statut' => 'ok',
]));

Route::middleware('verifier.token')->group(function () {
    foreach (['categories', 'localisations', 'biens'] as $ressource) {
        Route::get('/'.$ressource, [PatrimoineRegionalController::class, 'index'])
            ->defaults('ressource', $ressource);

        Route::post('/'.$ressource, [PatrimoineRegionalController::class, 'store'])
            ->defaults('ressource', $ressource);

        Route::get('/'.$ressource.'/{id}', [PatrimoineRegionalController::class, 'show'])
            ->whereNumber('id')->defaults('ressource', $ressource);

        Route::match(['PUT', 'PATCH'], '/'.$ressource.'/{id}', [
            PatrimoineRegionalController::class, 'update',
        ])->whereNumber('id')->defaults('ressource', $ressource);

        Route::delete('/'.$ressource.'/{id}', [PatrimoineRegionalController::class, 'destroy'])
            ->whereNumber('id')->defaults('ressource', $ressource);
    }

    foreach (['maintenances'] as $module) {
        Route::any('/'.$module.'/{suite?}', fn () => response()->json([
            'message' => 'Module temporairement fermé pendant sa régionalisation.',
        ], 503))->where('suite', '.*');
    }
});

require __DIR__.'/affectations.php';

require __DIR__.'/audit.php';
