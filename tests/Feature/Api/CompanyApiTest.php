<?php

/*
| API des entreprises :
|
| Action                | Sans jeton | Visiteur / Candidat / Éditeur | Admin
| Lister, voir          |     ✅     |              ✅               |  ✅
| Créer, modifier, supp.|    401     |             403               |  ✅
*/

use App\Models\Company;
use App\Models\Offer;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('GET /api/ping renvoie pong', function () {
    $this->getJson('/api/ping')->assertOk()->assertExactJson(['message' => 'pong']);
});

test('la liste est publique, triée par nom, avec le nombre d\'offres', function () {
    $zeta = Company::factory()->create(['nom' => 'Zeta']);
    Company::factory()->create(['nom' => 'Alpha']);
    Offer::factory()->count(2)->create(['company_id' => $zeta->id]);

    $reponse = $this->getJson('/api/entreprises')->assertOk();

    expect(array_column($reponse->json(), 'nom'))->toBe(['Alpha', 'Zeta']);
    expect($reponse->json('1.offers_count'))->toBe(2);
});

test('la fiche est publique, avec ses offres, 404 si absente', function () {
    $company = Company::factory()->create();
    Offer::factory()->create(['company_id' => $company->id]);

    $this->getJson("/api/entreprises/{$company->id}")->assertOk()->assertJsonCount(1, 'offers');
    $this->getJson('/api/entreprises/999')->assertNotFound();
});

test('écrire sans jeton : 401', function () {
    $company = Company::factory()->create();

    $this->postJson('/api/entreprises', ['nom' => 'Test'])->assertUnauthorized();
    $this->patchJson("/api/entreprises/{$company->id}", ['nom' => 'Test'])->assertUnauthorized();
    $this->deleteJson("/api/entreprises/{$company->id}")->assertUnauthorized();
});

test('visiteur, candidat et éditeur ne peuvent pas écrire : 403', function () {
    $company = Company::factory()->create();
    $autres = [User::factory()->create(), User::factory()->candidat()->create(), User::factory()->editeur()->create()];

    foreach ($autres as $user) {
        Sanctum::actingAs($user);
        $this->postJson('/api/entreprises', ['nom' => 'Test'])->assertForbidden();
        $this->deleteJson("/api/entreprises/{$company->id}")->assertForbidden();
    }
});

test('un admin crée, modifie et supprime une entreprise', function () {
    Sanctum::actingAs(User::factory()->admin()->create());

    $id = $this->postJson('/api/entreprises', ['nom' => 'Tilleul Web'])->assertCreated()->json('id');
    $this->patchJson("/api/entreprises/$id", ['nom' => 'Tilleul'])->assertOk()->assertJsonPath('nom', 'Tilleul');
    $this->deleteJson("/api/entreprises/$id")->assertNoContent();
    $this->getJson("/api/entreprises/$id")->assertNotFound();
});

test('validation : 422 ; PUT exige le nom, PATCH non', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $company = Company::factory()->create();

    $this->postJson('/api/entreprises', ['nom' => ''])->assertUnprocessable()->assertJsonValidationErrors('nom');
    $this->putJson("/api/entreprises/{$company->id}", [])->assertUnprocessable();
    $this->patchJson("/api/entreprises/{$company->id}", [])->assertOk();
});

test('une entreprise qui a des offres ne se supprime pas : 409', function () {
    Sanctum::actingAs(User::factory()->admin()->create());
    $company = Company::factory()->create();
    Offer::factory()->create(['company_id' => $company->id]);

    $this->deleteJson("/api/entreprises/{$company->id}")->assertStatus(409);
    expect(Company::whereKey($company->id)->exists())->toBeTrue();
});
