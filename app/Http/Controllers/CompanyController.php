<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompanyRequest;
use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Illuminate\View\View;

// Liste, détail et ajout : éditeurs et admins (middleware role dans routes/web.php).
// Modification et suppression : admin seulement (Gate modifier-donnees).
class CompanyController extends Controller
{
    /**
     * Liste des entreprises.
     */
    public function index(): View
    {
        $companies = Company::withCount('offers')->orderBy('nom')->paginate(15);

        return view('entreprises.index', compact('companies'));
    }

    /**
     * Formulaire d'ajout.
     */
    public function create(): View
    {
        return view('entreprises.create');
    }

    /**
     * Enregistre une nouvelle entreprise.
     */
    public function store(CompanyRequest $request): RedirectResponse
    {
        Company::create($request->validated());

        return redirect()
            ->route('entreprises.index')
            ->with('success', 'Entreprise ajoutée avec succès.');
    }

    /**
     * Détail d'une entreprise avec ses offres.
     */
    public function show(Company $company): View
    {
        // chaperone() rattache l'entreprise déjà chargée à chaque offre :
        // la carte affiche $offer->company sans une requête de plus.
        $company->load(['offers' => fn ($offers) => $offers->chaperone()->with('user')]);

        return view('entreprises.show', compact('company'));
    }

    /**
     * Formulaire de modification.
     */
    #[Authorize('modifier-donnees')]
    public function edit(Company $company): View
    {
        return view('entreprises.edit', compact('company'));
    }

    /**
     * Met à jour une entreprise.
     */
    #[Authorize('modifier-donnees')]
    public function update(CompanyRequest $request, Company $company): RedirectResponse
    {
        $company->update($request->validated());

        return redirect()
            ->route('entreprises.index')
            ->with('success', 'Entreprise modifiée avec succès.');
    }

    /**
     * Supprime une entreprise (refusé si elle a encore des offres).
     */
    #[Authorize('modifier-donnees')]
    public function destroy(Company $company): RedirectResponse
    {
        if ($company->offers()->exists()) {
            return redirect()
                ->route('entreprises.index')
                ->with('error', "Impossible de supprimer « {$company->nom} » : elle a encore des offres.");
        }

        $company->delete();

        return redirect()
            ->route('entreprises.index')
            ->with('success', 'Entreprise supprimée avec succès.');
    }
}
