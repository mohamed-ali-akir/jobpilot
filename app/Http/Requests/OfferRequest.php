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
                
        // PATCH (API) = mise à jour partielle : on ne vérifie que les champs envoyés.
        // Le site utilise POST et PUT : pour lui, rien ne change, tout reste obligatoire.
        $obligatoire = $this->isMethod('patch') ? ['sometimes', 'required'] : ['required'];

        return [
            'name' => [...$obligatoire, 'string', 'max:255'],
            'company_id' => [...$obligatoire, 'exists:companies,id'],
            'type_contrat' => [...$obligatoire, Rule::in(Offer::TYPES_CONTRAT)],
            'date_debut' => [...$obligatoire, 'date'],
            'salaire' => [...$obligatoire, 'integer', 'min:0'],
            'address' => [...$obligatoire, 'string', 'max:255'],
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
            'company_id.exists' => 'Cette entreprise n\'existe pas.',
            'type_contrat.required' => 'Choisissez un type de contrat.',
            'type_contrat.in' => 'Type de contrat invalide.',
            'date_debut.required' => 'La date de début est obligatoire.',
            'date_debut.date' => 'La date de début n\'est pas valide.',
            'salaire.required' => 'Le salaire est obligatoire.',
            'salaire.integer' => 'Le salaire doit être un nombre entier.',
            'salaire.min' => 'Le salaire ne peut pas être négatif.',
            'address.required' => 'La localisation est obligatoire.',
        ];
    }
}
