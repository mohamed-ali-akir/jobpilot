<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // POST /api/login : renvoie un jeton Sanctum
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Identifiants incorrects'], 401);
        }

        return response()->json(['token' => $user->createToken('api')->plainTextToken]);
    }

    // POST /api/logout : révoque le jeton utilisé pour cette requête
    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    // GET /api/me : l'utilisateur du jeton (le mot de passe est caché par le modèle)
    public function me(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }
}
