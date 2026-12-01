<?php

// Les listes sont découpées en pages : on ne charge jamais toute une table d'un coup.

use App\Models\Candidat;
use App\Models\Company;
use App\Models\Offer;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

test('la liste des offres affiche 10 offres par page', function () {
    Offer::factory()->count(12)->create();

    $page1 = $this->get(route('offres.index'))->assertOk()
        ->assertSee('12 offre(s) publiée(s)')
        ->assertSee('page=2'); // le lien vers la page suivante est affiché
    expect($page1->viewData('offers'))->toHaveCount(10);

    $page2 = $this->get(route('offres.index', ['page' => 2]))->assertOk();
    expect($page2->viewData('offers'))->toHaveCount(2);
});

test('« Mes offres » est paginée', function () {
    $editeur = User::factory()->editeur()->create();
    Offer::factory()->for($editeur)->count(11)->create();

    $page1 = $this->actingAs($editeur)->get(route('offres.mine'))->assertOk();
    expect($page1->viewData('offers'))->toHaveCount(10);
    expect($page1->viewData('offers')->total())->toBe(11);
});

test('les listes des entreprises et des candidats affichent 15 lignes par page', function () {
    Company::factory()->count(16)->create();
    Candidat::factory()->count(16)->create();
    $this->actingAs(User::factory()->admin()->create());

    $entreprises = $this->get(route('entreprises.index'))->assertOk();
    expect($entreprises->viewData('companies'))->toHaveCount(15);
    expect($this->get(route('entreprises.index', ['page' => 2]))->viewData('companies'))->toHaveCount(1);

    $candidats = $this->get(route('candidats.index'))->assertOk();
    expect($candidats->viewData('candidats'))->toHaveCount(15);
    expect($this->get(route('candidats.index', ['page' => 2]))->viewData('candidats'))->toHaveCount(1);
});

test('« Mes candidatures » est paginée', function () {
    $user = User::factory()->candidat()->create();
    $fiche = $user->candidat()->create(['firstname' => 'Lina', 'lastname' => 'Martin']);
    $fiche->offers()->attach(Offer::factory()->count(16)->create());

    $page1 = $this->actingAs($user)->get(route('candidatures.index'))->assertOk();
    expect($page1->viewData('offers'))->toHaveCount(15);
    expect($page1->viewData('offers')->total())->toBe(16);
});

test('« Mes candidatures » s\'affiche pour un candidat qui n\'a pas encore de fiche', function () {
    $this->actingAs(User::factory()->candidat()->create())
        ->get(route('candidatures.index'))
        ->assertOk()
        // false : le texte est écrit tel quel dans la vue, l'apostrophe n'y est pas échappée
        ->assertSee("Vous n'avez encore postulé à aucune offre.", false);
});

test('la liste des utilisateurs affiche 20 comptes par page', function () {
    User::factory()->count(21)->create();

    $page1 = $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.users.index'))->assertOk();
    expect($page1->viewData('users'))->toHaveCount(20);
    expect($page1->viewData('users')->total())->toBe(22);
});

test('les colonnes qui trient les listes ont un index', function (string $table, string $colonne) {
    $colonnesIndexees = collect(Schema::getIndexes($table))->pluck('columns');

    expect($colonnesIndexees)->toContain([$colonne]);
})->with([
    'offres récentes' => ['offers', 'created_at'],
    'offres par nom' => ['offers', 'name'],
    'entreprises' => ['companies', 'nom'],
    'candidats' => ['candidats', 'lastname'],
    'comptes' => ['users', 'name'],
]);

test('les clés étrangères qui filtrent les listes ont un index', function (string $table, array $colonnes) {
    // SQLite n'indexe pas une clé étrangère tout seul
    $colonnesIndexees = collect(Schema::getIndexes($table))->pluck('columns');

    expect($colonnesIndexees)->toContain($colonnes);
})->with([
    'offres d\'une entreprise' => ['offers', ['company_id']],
    'mes offres, les plus récentes d\'abord' => ['offers', ['user_id', 'created_at']],
    'candidats d\'une offre' => ['candidat_offer', ['offer_id']],
]);
