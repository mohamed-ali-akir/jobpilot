<?php

use App\Http\Controllers\Api\CompanyController;
use Illuminate\Support\Facades\Route;

// Test de l'API : GET /api/ping
Route::get('/ping', function () {
    return response()->json(['message' => 'pong']);
});

// Lecture publique
Route::apiResource('entreprises', CompanyController::class)
    ->only(['index', 'show'])
    ->parameters(['entreprises' => 'company']);
// TODO : offres (à faire par moi)

// Écriture : jeton obligatoire (401 sinon) et rôle admin (403 sinon)
Route::middleware(['auth:sanctum', 'can:admin'])->group(function () {
    Route::apiResource('entreprises', CompanyController::class)
        ->except(['index', 'show'])
        ->parameters(['entreprises' => 'company']);
    // TODO : offres (à faire par moi)
});
