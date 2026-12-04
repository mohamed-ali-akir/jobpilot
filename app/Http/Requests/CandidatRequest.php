<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

// Une seule classe pour l'ajout et la modification : les règles sont les mêmes
class CandidatRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Les droits sont vérifiés par le middleware role et par #[Authorize] sur le contrôleur
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'firstname' => ['required', 'string', 'max:255'],
            'lastname' => ['required', 'string', 'max:255'],
            'offers' => ['nullable', 'array'],
            // Chaque offre cochée : un identifiant entier, qui existe, sans doublon
            'offers.*' => ['integer', 'distinct', 'exists:offers,id'],
        ];
    }

    /**
     * Messages d'erreur en français.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'firstname.required' => 'Le prénom est obligatoire.',
            'lastname.required' => 'Le nom est obligatoire.',
            'offers.array' => 'La liste des offres n\'est pas valide.',
            'offers.*.integer' => 'Une des offres sélectionnées n\'est pas valide.',
            'offers.*.distinct' => 'Une offre est sélectionnée deux fois.',
            'offers.*.exists' => 'Une des offres sélectionnées n\'existe pas.',
        ];
    }
}
