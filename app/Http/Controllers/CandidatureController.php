<?php

namespace App\Http\Controllers;

use App\Models\Candidat;
use App\Models\Offer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Illuminate\View\View;

// Connexion et e-mail vérifié obligatoires, comme pour publier une offre
#[Middleware('auth')]
#[Middleware('verified')]
// Pas plus de 60 candidatures ou retraits par minute et par utilisateur
#[Middleware('throttle:60,1', only: ['store', 'destroy'])]
class CandidatureController extends Controller
{
    // Mes candidatures : réservé au rôle candidat (Gate)
    #[Authorize('candidater')]
    public function index(Request $request): View
    {
        $candidat = $request->user()->candidat;

        // Pas encore de fiche candidat = aucune candidature : on affiche une page vide
        $offers = $candidat
            ? $candidat->offers()->with('company')->orderByPivot('created_at', 'desc')->paginate(15)
            : new LengthAwarePaginator([], 0, 15);

        return view('candidatures.index', compact('offers'));
    }

    // Postuler : candidat qui n'a pas encore postulé (Policy apply)
    #[Authorize('apply', 'offer')]
    public function store(Request $request, Offer $offer): RedirectResponse
    {
        $candidat = $this->ficheCandidat($request->user());
        $candidat->offers()->syncWithoutDetaching([$offer->id]);

        return to_route('offres.show', $offer)->with('success', 'Candidature envoyée.');
    }

    // Retirer : candidat qui a déjà postulé (Policy withdraw)
    #[Authorize('withdraw', 'offer')]
    public function destroy(Request $request, Offer $offer): RedirectResponse
    {
        $request->user()->candidat->offers()->detach($offer->id);

        return back()->with('success', 'Candidature retirée.');
    }

    // Fiche candidat du compte, créée au premier "Postuler".
    // Prénom = premier mot du nom, nom de famille = le reste ; un nom d'un seul mot sert aux deux (le nom est obligatoire).
    private function ficheCandidat(User $user): Candidat
    {
        // \s+ et pas ' ' : avec deux espaces, le nom de famille commençait par une espace
        $morceaux = preg_split('/\s+/u', trim($user->name), 2) ?: [$user->name];

        return $user->candidat()->firstOrCreate([], [
            'firstname' => $morceaux[0],
            'lastname' => $morceaux[1] ?? $morceaux[0],
        ]);
    }
}
