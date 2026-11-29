<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

// Une seule classe pour l'ajout et la modification : les règles sont les mêmes
class CompanyRequest extends FormRequest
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
        // API : un PATCH ne valide que les champs envoyés ; POST et PUT exigent tous les champs
        $obligatoire = $this->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];

        return [
            'nom' => [...$obligatoire, 'string', 'max:255'],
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
            'nom.required' => 'Le nom de l\'entreprise est obligatoire.',
        ];
    }
}
