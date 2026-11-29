<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CompanyController;
use Illuminate\Support\Facades\Route;

// Test de l'API : GET /api/ping
Route::get('/ping', function () {
    return response()->json(['message' => 'pong']);
});

// Authentification : 5 essais de connexion par minute
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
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
