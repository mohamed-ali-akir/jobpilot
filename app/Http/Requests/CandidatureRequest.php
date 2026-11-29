<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// API : création d'une candidature (on ne choisit que l'offre)
class CandidatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Les droits sont vérifiés dans le contrôleur avec Gate::authorize() (CandidaturePolicy)
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'offer_id' => [
                'required',
                'integer',
                Rule::exists('offers', 'id'),
                // une seule candidature par offre et par candidat
                Rule::unique('candidat_offer', 'offer_id')->where('candidat_id', $this->user()->candidat?->id),
            ],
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
            'offer_id.exists' => 'Cette offre n\'existe pas.',
            'offer_id.unique' => 'Vous avez déjà postulé à cette offre.',
        ];
    }
}
