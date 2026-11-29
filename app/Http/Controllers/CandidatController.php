<?php

namespace App\Http\Controllers;

use App\Http\Requests\CandidatRequest;
use App\Models\Candidat;
use App\Models\Offer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\View\View;

// Liste, détail et ajout : éditeurs et admins (middleware role dans routes/web.php).
// Modification et suppression : admin seulement (Gate modifier-donnees).
class CandidatController extends Controller
{
    /**
     * Liste des candidats.
     */
    public function index(): View
    {
        $candidats = Candidat::withCount('offers')->orderBy('lastname')->paginate(15);

        return view('candidats.index', compact('candidats'));
    }

    /**
     * Formulaire d'ajout.
     */
    public function create(): View
    {
        $offers = Offer::with('company')->orderBy('name')->get();

        return view('candidats.create', compact('offers'));
    }

    /**
     * Enregistre un nouveau candidat et ses candidatures.
     */
    public function store(CandidatRequest $request): RedirectResponse
    {
        $candidat = Candidat::create($request->safe()->only(['firstname', 'lastname']));

        // Relation many-to-many : on enregistre les offres choisies dans la table pivot
        // validated() : on ne prend que les données passées par la validation
        $candidat->offers()->sync($request->validated('offers') ?? []);

        return redirect()
            ->route('candidats.index')
            ->with('success', 'Candidat ajouté avec succès.');
    }

    /**
     * Détail d'un candidat avec ses candidatures.
     */
    public function show(Candidat $candidat): View
    {
        $candidat->load('offers.company', 'offers.user');

        return view('candidats.show', compact('candidat'));
    }

    /**
     * Formulaire de modification.
     */
    #[Authorize('modifier-donnees')]
    public function edit(Candidat $candidat): View
    {
        $offers = Offer::with('company')->orderBy('name')->get();

        return view('candidats.edit', compact('candidat', 'offers'));
    }

    /**
     * Met à jour un candidat et ses candidatures.
     */
    #[Authorize('modifier-donnees')]
    public function update(CandidatRequest $request, Candidat $candidat): RedirectResponse
    {
        $candidat->update($request->safe()->only(['firstname', 'lastname']));
        $candidat->offers()->sync($request->validated('offers') ?? []);

        return redirect()
            ->route('candidats.index')
            ->with('success', 'Candidat modifié avec succès.');
    }

    /**
     * Supprime un candidat (ses candidatures sont supprimées en cascade).
     */
    #[Authorize('modifier-donnees')]
    public function destroy(Candidat $candidat): RedirectResponse
    {
        $candidat->delete();

        return redirect()
            ->route('candidats.index')
            ->with('success', 'Candidat supprimé avec succès.');
    }
}
