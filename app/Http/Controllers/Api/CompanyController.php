<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompanyRequest;
use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class CompanyController extends Controller
{
    // GET /api/entreprises : triées par nom, avec le nombre d'offres
    public function index(): JsonResponse
    {
        $companies = Company::withCount('offers')->orderBy('nom')->get();

        return response()->json($companies);
    }

    // POST /api/entreprises
    public function store(CompanyRequest $request): JsonResponse
    {
        $company = Company::create($request->validated());

        return response()->json($company, 201);
    }

    // GET /api/entreprises/{company} : avec ses offres (404 automatique si absente)
    public function show(Company $company): JsonResponse
    {
        return response()->json($company->load('offers'));
    }

    // PUT / PATCH /api/entreprises/{company}
    public function update(CompanyRequest $request, Company $company): JsonResponse
    {
        $company->update($request->validated());

        return response()->json($company);
    }

    // DELETE /api/entreprises/{company} : refusé tant qu'elle a des offres (même règle que le site)
    public function destroy(Company $company): JsonResponse|Response
    {
        if ($company->offers()->exists()) {
            return response()->json([
                'message' => "Impossible de supprimer « {$company->nom} » : elle a encore des offres.",
            ], 409);
        }

        $company->delete();

        return response()->noContent();
    }
}
