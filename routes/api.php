<?php

use App\Http\Controllers\Api\OfferController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Étape 1 : première route de l'API (test)
Route::get('/ping', fn () => ['message' => 'pong']);

// Toutes les routes nommées de l'API commencent par "api." (api.offres.index...)
// pour ne pas écraser celles du site (offres.index...)
Route::name('api.')->group(function () {
    // Étape 2 : lecture des offres, ouverte à tous
    Route::apiResource('offres', OfferController::class)
        ->only(['index', 'show'])
        ->parameters(['offres' => 'offer']);

    // Écriture : jeton obligatoire (les droits sont vérifiés dans les contrôleurs)
    Route::middleware('auth:sanctum')->group(function () {
        // Étape 4 : créer, modifier, supprimer une offre
        Route::apiResource('offres', OfferController::class)
            ->except(['index', 'show'])
            ->parameters(['offres' => 'offer']);
    });
});