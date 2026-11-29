<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Une candidature = une ligne de la table pivot candidat_offer (utilisée par l'API)
class Candidature extends Model
{
    protected $table = 'candidat_offer';

    // candidat_id n'est volontairement PAS remplissable : il vient du jeton
    protected $fillable = ['offer_id'];

    /** @return BelongsTo<Candidat, $this> */
    public function candidat(): BelongsTo
    {
        return $this->belongsTo(Candidat::class);
    }

    /** @return BelongsTo<Offer, $this> */
    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }
}
