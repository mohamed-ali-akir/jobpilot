<?php

namespace App\Http\Requests;

use App\Models\Offer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Les droits sont vérifiés par #[Authorize] sur le contrôleur (étape suivante)
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'type_contrat' => ['required', Rule::in(Offer::TYPES_CONTRAT)],
            'date_debut' => ['required', 'date'],
            // Salaire mensuel en euros : une borne haute évite les valeurs absurdes
            // (et un nombre trop grand pour la colonne integer)
            'salaire' => ['required', 'integer', 'min:0', 'max:100000'],
            'address' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Le titre de l\'offre est obligatoire.',
            'company_id.required' => 'Choisissez une entreprise.',
            'company_id.integer' => 'Cette entreprise n\'existe pas.',
            'company_id.exists' => 'Cette entreprise n\'existe pas.',
            'type_contrat.required' => 'Choisissez un type de contrat.',
            'type_contrat.in' => 'Type de contrat invalide.',
            'date_debut.required' => 'La date de début est obligatoire.',
            'date_debut.date' => 'La date de début n\'est pas valide.',
            'salaire.required' => 'Le salaire est obligatoire.',
            'salaire.integer' => 'Le salaire doit être un nombre entier.',
            'salaire.min' => 'Le salaire ne peut pas être négatif.',
            'salaire.max' => 'Le salaire mensuel ne peut pas dépasser 100 000 €.',
            'address.required' => 'La localisation est obligatoire.',
        ];
    }
}
