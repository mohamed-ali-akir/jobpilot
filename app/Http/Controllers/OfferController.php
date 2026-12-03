<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OfferRequest;
use App\Models\Offer;
use Illuminate\Routing\Attributes\Controllers\Authorize;

class OfferController extends Controller
{
    // GET /api/offres : toutes les offres, avec leur entreprise
    public function index()
    {
        return Offer::with('company')->latest()->get();
    }

    // GET /api/offres/{offer} : une offre, avec son entreprise
    public function show(Offer $offer)
    {
        return $offer->load('company');
    }

    // POST /api/offres : éditeur ou admin (OfferPolicy::create)
    #[Authorize('create', Offer::class)]
    public function store(OfferRequest $request)
    {
        // L'auteur = le propriétaire du jeton, jamais une valeur envoyée
        $offer = $request->user()->offers()->create($request->validated());

        return response()->json($offer->load('company'), 201);
    }

    // PUT ou PATCH /api/offres/{offer} : l'admin, ou l'éditeur auteur de l'offre (OfferPolicy::update)
    #[Authorize('update', 'offer')]
    public function update(OfferRequest $request, Offer $offer)
    {
        $offer->update($request->validated());

        return $offer->load('company');
    }

    // DELETE /api/offres/{offer} : admin uniquement (OfferPolicy::delete)
    #[Authorize('delete', 'offer')]
    public function destroy(Offer $offer)
    {
        $offer->delete();

        return response()->noContent(); // 204
    }
}