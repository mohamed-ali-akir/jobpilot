<?php

namespace App\Http\Controllers;

use App\Http\Requests\OfferRequest;
use App\Models\Company;
use App\Models\Offer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// Connexion obligatoire, SAUF pour consulter les offres (liste et détail)
#[Middleware('auth', except: ['index', 'show'])]
#[Middleware('verified', except: ['index', 'show'])]
// Pas plus de 60 envois de formulaire par minute et par utilisateur
#[Middleware('throttle:60,1', only: ['store', 'update', 'destroy'])]
class OfferController extends Controller
{
    public function index(): View
    {
        // paginate(10) : 10 offres par page, au lieu de charger toute la table
        $offers = Offer::with('company', 'user')->withCount('candidats')->latest()->paginate(10);

        return view('offres.index', ['offers' => $offers, 'titre' => 'Offres d\'emploi']);
    }

    // « Mes offres » : seulement celles de l'utilisateur connecté
    #[Authorize('create', Offer::class)]
    public function mine(Request $request): View
    {
        // chaperone() : l'auteur de chaque offre est l'utilisateur connecté, déjà chargé
        $offers = $request->user()->offers()->chaperone()
            ->with('company')->withCount('candidats')->latest()->paginate(10);

        return view('offres.index', ['offers' => $offers, 'titre' => 'Mes offres']);
    }

    #[Authorize('create', Offer::class)]
    public function create(): View
    {
        return view('offres.create', [
            'companies' => Company::orderBy('nom')->get(),
            'typesContrat' => Offer::TYPES_CONTRAT,
        ]);
    }

    #[Authorize('create', Offer::class)]
    public function store(OfferRequest $request): RedirectResponse
    {
        // L'auteur = l'utilisateur connecté, jamais une valeur du formulaire
        $request->user()->offers()->create($request->validated());

        return to_route('offres.index')->with('success', 'Offre ajoutée avec succès.');
    }

    public function show(Request $request, Offer $offer): View
    {
        $offer->load('company', 'user');

        // La liste des candidats n'est chargée que pour ceux qui ont le droit de la voir :
        // éditeur ou admin, avec un e-mail vérifié comme pour la liste des candidats elle-même
        // (cette page est publique, donc la route ne passe pas par le middleware verified ;
        // c'est Gate::before, dans AppServiceProvider, qui refuse tout droit sans e-mail vérifié)
        $voitCandidats = Gate::allows('gerer-donnees');

        if ($voitCandidats) {
            $offer->load('candidats');
        }

        // Candidature de l'utilisateur connecté à cette offre (null s'il n'a pas postulé) :
        // la vue y choisit entre Postuler et Retirer et y lit la date, sans refaire la recherche.
        // Seul un candidat voit ce bloc (@can('candidater')) : inutile de chercher pour les autres.
        $maCandidature = Gate::allows('candidater')
            ? $request->user()?->candidat?->offers()->whereKey($offer->id)->first()
            : null;

        return view('offres.show', compact('offer', 'maCandidature', 'voitCandidats'));
    }

    #[Authorize('update', 'offer')] // 'offer' = nom du paramètre dans l'URL
    public function edit(Offer $offer): View
    {
        return view('offres.edit', [
            'offer' => $offer,
            'companies' => Company::orderBy('nom')->get(),
            'typesContrat' => Offer::TYPES_CONTRAT,
        ]);
    }

    #[Authorize('update', 'offer')]
    public function update(OfferRequest $request, Offer $offer): RedirectResponse
    {
        $offer->update($request->validated());

        return to_route('offres.index')->with('success', 'Offre modifiée avec succès.');
    }

    #[Authorize('delete', 'offer')]
    public function destroy(Offer $offer): RedirectResponse
    {
        $offer->delete();

        return to_route('offres.index')->with('success', 'Offre supprimée avec succès.');
    }
}
