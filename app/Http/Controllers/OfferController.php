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
    public function index(Request $request): View
    {
        $filtres = $this->filtres($request);

        // paginate(10) : 10 offres par page, au lieu de charger toute la table.
        // withQueryString() garde la recherche dans les liens de pagination.
        $offers = Offer::with('company', 'user')->withCount('candidats')
            ->filtrer($filtres)->latest()->paginate(10)->withQueryString();

        return view('offres.index', [
            'offers' => $offers,
            'titre' => 'Offres d\'emploi',
            'filtres' => $filtres,
            'typesContrat' => Offer::TYPES_CONTRAT,
            'routeListe' => 'offres.index',
        ]);
    }

    /**
     * Critères de recherche lus dans l'URL (?q=…&ville=…&contrat=…), de façon tolérante :
     * une requête GET ne doit jamais rediriger. Contrat hors liste ou valeur non textuelle :
     * ignoré ; q et ville : tronqués à 100 caractères.
     *
     * @return array{q: string, ville: string, contrat: string}
     */
    private function filtres(Request $request): array
    {
        $contrat = $request->query('contrat');

        return [
            'q' => $this->texteBorne($request->query('q')),
            'ville' => $this->texteBorne($request->query('ville')),
            'contrat' => is_string($contrat) && in_array($contrat, Offer::TYPES_CONTRAT, true) ? $contrat : '',
        ];
    }

    private function texteBorne(mixed $valeur): string
    {
        return is_string($valeur) ? trim(mb_substr(trim($valeur), 0, 100)) : '';
    }

    // « Mes offres » : seulement celles de l'utilisateur connecté
    #[Authorize('create', Offer::class)]
    public function mine(Request $request): View
    {
        $filtres = $this->filtres($request);

        // chaperone() : l'auteur de chaque offre est l'utilisateur connecté, déjà chargé
        $offers = $request->user()->offers()->chaperone()
            ->with('company')->withCount('candidats')
            ->filtrer($filtres)->latest()->paginate(10)->withQueryString();

        return view('offres.index', [
            'offers' => $offers,
            'titre' => 'Mes offres',
            'filtres' => $filtres,
            'typesContrat' => Offer::TYPES_CONTRAT,
            'routeListe' => 'offres.mine',
        ]);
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
