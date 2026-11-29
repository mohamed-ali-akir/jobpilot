<?php

use Illuminate\Support\Facades\Route;

// Test de l'API : GET /api/ping
Route::get('/ping', function () {
    return response()->json(['message' => 'pong']);
});
