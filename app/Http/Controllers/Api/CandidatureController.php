<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CandidatureRequest;
use App\Models\Candidat;
use App\Models\Candidature;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CandidatureController extends Controller
{
    // GET /api/candidatures : un candidat voit les siennes, un admin voit tout
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $candidatures = Candidature::with('offer.company')
            ->when(! $user->isAdmin(), fn ($query) => $query->where('candidat_id', $user->candidat?->id))
            ->orderBy('id')
            ->get();

        return response()->json($candidatures);
    }

    // POST /api/candidatures : le candidat vient du jeton, jamais du JSON
    public function store(CandidatureRequest $request): JsonResponse
    {
        Gate::authorize('create', Candidature::class);

        $candidature = new Candidature($request->validated());
        $candidature->candidat_id = $this->ficheCandidat($request->user())->id;
        $candidature->save();

        return response()->json($candidature->load('offer.company'), 201);
    }

    // GET /api/candidatures/{candidature} (404 automatique si absente)
    public function show(Candidature $candidature): JsonResponse
    {
        Gate::authorize('view', $candidature);

        return response()->json($candidature->load('offer.company'));
    }

    // DELETE /api/candidatures/{candidature}
    public function destroy(Candidature $candidature): Response
    {
        Gate::authorize('delete', $candidature);

        $candidature->delete();

        return response()->noContent();
    }

    // Fiche candidat du compte, créée à la première candidature (comme sur le site)
    private function ficheCandidat(User $user): Candidat
    {
        $morceaux = explode(' ', trim($user->name), 2);

        return $user->candidat()->firstOrCreate([], [
            'firstname' => $morceaux[0],
            'lastname' => $morceaux[1] ?? $morceaux[0],
        ]);
    }
}
