<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Étape 1 : première route de l'API (test)
Route::get('/ping', fn () => ['message' => 'pong']);