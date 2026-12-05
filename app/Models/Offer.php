<?php

namespace App\Models;

use Database\Factories\OfferFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Offer extends Model
{
    /** @use HasFactory<OfferFactory> */
    use HasFactory;

    /**
     * Types de contrat proposés dans les formulaires.
     */
    public const TYPES_CONTRAT = ['CDI', 'CDD', 'Alternance', 'Stage', 'Intérim'];

    protected $fillable = [
        'name',
        'company_id',
        'type_contrat',
        'date_debut',
        'salaire',
        'address',
    ];

    protected function casts(): array
    {
        return [
            'date_debut' => 'date',
        ];
    }

    /**
     * Filtre la liste : texte (titre ou entreprise), ville (le champ « address »)
     * et type de contrat. Un critère vide est ignoré. Les % et _ saisis sont échappés
     * pour être cherchés tels quels ; les valeurs passent par des paramètres liés.
     *
     * @param  Builder<Offer>  $query
     * @param  array{q?: ?string, ville?: ?string, contrat?: ?string}  $filtres
     */
    #[Scope]
    protected function filtrer(Builder $query, array $filtres): void
    {
        $like = fn (string $valeur): string => '%'.preg_replace('/[!%_]/', '!$0', $valeur).'%';

        if (filled($filtres['q'] ?? null)) {
            $motif = $like($filtres['q']);
            $query->where(function (Builder $q) use ($motif) {
                $q->whereRaw("offers.name LIKE ? ESCAPE '!'", [$motif])
                    ->orWhereHas('company', fn (Builder $c) => $c->whereRaw("nom LIKE ? ESCAPE '!'", [$motif]));
            });
        }

        if (filled($filtres['ville'] ?? null)) {
            $query->whereRaw("offers.address LIKE ? ESCAPE '!'", [$like($filtres['ville'])]);
        }

        if (in_array($filtres['contrat'] ?? null, self::TYPES_CONTRAT, true)) {
            $query->where('type_contrat', $filtres['contrat']);
        }
    }

    /**
     * Une offre appartient à une entreprise (inverse du hasMany).
     *
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Les candidats ayant postulé à cette offre (relation n-n).
     *
     * @return BelongsToMany<Candidat, $this>
     */
    public function candidats(): BelongsToMany
    {
        return $this->belongsToMany(Candidat::class)->withTimestamps();
    }

    // L'auteur de l'offre (relation inverse du hasMany)
    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
