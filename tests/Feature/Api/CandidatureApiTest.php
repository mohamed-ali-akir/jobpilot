<?php

/*
| API des candidatures (toutes les routes avec jeton) :
|
| Action     | Sans jeton | Candidat              | Visiteur / Éditeur | Admin
| Lister     |    401     | les siennes           | aucune             | toutes
| Voir       |    401     | la sienne (403 sinon) | 403                | toutes
| Créer      |    401     | ✅ (une par offre)    | 403                | 403
| Supprimer  |    401     | la sienne (403 sinon) | 403                | toutes
*/

use App\Models\Candidat;
use App\Models\Candidature;
use App\Models\Offer;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

// Un compte candidat qui a déjà postulé à $offer
function candidatAyantPostule(Offer $offer): User
{
    $user = User::factory()->candidat()->create();
    $candidat = Candidat::factory()->create(['user_id' => $user->id]);
    $candidat->offers()->attach($offer->id);

    return $user;
}

test('sans jeton : 401', function () {
    $this->getJson('/api/candidatures')->assertUnauthorized();
    $this->postJson('/api/candidatures', ['offer_id' => 1])->assertUnauthorized();
});

test('liste : un candidat voit les siennes avec offre et entreprise, un admin voit tout', function () {
    [$a, $b] = Offer::factory()->count(2)->create();
    $lea = candidatAyantPostule($a);
    candidatAyantPostule($b);

    Sanctum::actingAs($lea);
    $this->getJson('/api/candidatures')->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.offer.id', $a->id)
        ->assertJsonPath('0.offer.company.id', $a->company_id);

    Sanctum::actingAs(User::factory()->admin()->create());
    $this->getJson('/api/candidatures')->assertOk()->assertJsonCount(2);
});

test('voir : la sienne, 403 pour celle d\'un autre, 404 si absente', function () {
    [$a, $b] = Offer::factory()->count(2)->create();
    $lea = candidatAyantPostule($a);
    candidatAyantPostule($b);
    $sienne = Candidature::where('offer_id', $a->id)->first();
    $autre = Candidature::where('offer_id', $b->id)->first();

    Sanctum::actingAs($lea);
    $this->getJson("/api/candidatures/{$sienne->id}")->assertOk()->assertJsonPath('offer.company.id', $a->company_id);
    $this->getJson("/api/candidatures/{$autre->id}")->assertForbidden();
    $this->getJson('/api/candidatures/999')->assertNotFound();
});

test('création : le candidat vient du jeton, sa fiche est créée au besoin', function () {
    $offer = Offer::factory()->create();
    $user = User::factory()->candidat()->create(['name' => 'Lina Martin']);
    $intrus = Candidat::factory()->create();

    Sanctum::actingAs($user);
    $this->postJson('/api/candidatures', ['offer_id' => $offer->id, 'candidat_id' => $intrus->id])
        ->assertCreated()
        ->assertJsonPath('offer.id', $offer->id);

    $fiche = $user->candidat()->first();
    expect($fiche->lastname)->toBe('Martin');
    expect(Candidature::sole()->candidat_id)->toBe($fiche->id);
});

test('création refusée (422) : offre absente ou doublon', function () {
    $offer = Offer::factory()->create();
    Sanctum::actingAs(candidatAyantPostule($offer));

    $this->postJson('/api/candidatures', ['offer_id' => 999])->assertUnprocessable()->assertJsonValidationErrors('offer_id');
    $this->postJson('/api/candidatures', ['offer_id' => $offer->id])->assertUnprocessable()->assertJsonValidationErrors('offer_id');
});

test('admin, éditeur et visiteur ne postulent pas : 403', function () {
    $offer = Offer::factory()->create();

    foreach ([User::factory()->admin()->create(), User::factory()->editeur()->create(), User::factory()->create()] as $user) {
        Sanctum::actingAs($user);
        $this->postJson('/api/candidatures', ['offer_id' => $offer->id])->assertForbidden();
    }
    expect(Candidature::count())->toBe(0);
});

test('suppression : la sienne, pas celle d\'un autre ; un admin supprime n\'importe laquelle', function () {
    [$a, $b] = Offer::factory()->count(2)->create();
    $lea = candidatAyantPostule($a);
    candidatAyantPostule($b);
    $sienne = Candidature::where('offer_id', $a->id)->first();
    $autre = Candidature::where('offer_id', $b->id)->first();

    Sanctum::actingAs($lea);
    $this->deleteJson("/api/candidatures/{$autre->id}")->assertForbidden();
    $this->deleteJson("/api/candidatures/{$sienne->id}")->assertNoContent();

    Sanctum::actingAs(User::factory()->admin()->create());
    $this->deleteJson("/api/candidatures/{$autre->id}")->assertNoContent();
    expect(Candidature::count())->toBe(0);
});

test('pas de modification d\'une candidature', function () {
    $offer = Offer::factory()->create();
    $lea = candidatAyantPostule($offer);
    $candidature = Candidature::sole();

    Sanctum::actingAs($lea);
    $this->patchJson("/api/candidatures/{$candidature->id}", ['offer_id' => 999])->assertStatus(405);
});
