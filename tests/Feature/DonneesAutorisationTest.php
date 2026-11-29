<?php

/*
| Vérifie automatiquement les droits sur les entreprises et les candidats.
| Ce sont des données partagées, sans auteur : un éditeur ne doit pas pouvoir
| modifier ou supprimer ce qu'un autre a saisi.
|
| Action                    | Invité | Visiteur | Candidat | Éditeur | Admin
| Voir la liste / le détail |   ❌   |    ❌    |    ❌    |   ✅    |  ✅
| Ajouter                   |   ❌   |    ❌    |    ❌    |   ✅    |  ✅
| Modifier / supprimer      |   ❌   |    ❌    |    ❌    |   ❌    |  ✅
*/

use App\Models\Candidat;
use App\Models\Company;
use App\Models\Offer;
use App\Models\User;

// ---------- Invité, visiteur, candidat ----------

test('un invité est renvoyé vers la connexion', function () {
    $this->get(route('entreprises.index'))->assertRedirect(route('login'));
    $this->get(route('candidats.index'))->assertRedirect(route('login'));
});

test('un candidat n\'accède ni aux entreprises, ni aux candidats, ni à l\'administration', function () {
    $company = Company::factory()->create();
    $this->actingAs(User::factory()->candidat()->create());

    $this->get(route('entreprises.index'))->assertForbidden();
    $this->get(route('candidats.index'))->assertForbidden();
    $this->post(route('entreprises.store'), ['nom' => 'JobCorp'])->assertForbidden();
    $this->delete(route('entreprises.destroy', $company))->assertForbidden();
    $this->get(route('admin.users.index'))->assertForbidden();

    $this->assertModelExists($company);
    expect(Company::count())->toBe(1);
});

// ---------- Éditeur ----------

test('un éditeur consulte et ajoute des entreprises et des candidats', function () {
    $offer = Offer::factory()->create();
    $candidat = Candidat::factory()->create();
    $this->actingAs(User::factory()->editeur()->create());

    $this->get(route('entreprises.index'))->assertOk();
    $this->get(route('entreprises.show', $offer->company))->assertOk();
    $this->get(route('candidats.index'))->assertOk();
    $this->get(route('candidats.show', $candidat))->assertOk();

    $this->post(route('entreprises.store'), ['nom' => 'JobCorp'])->assertSessionHas('success');
    $this->post(route('candidats.store'), ['firstname' => 'Nabil', 'lastname' => 'Martin'])
        ->assertSessionHas('success');

    expect(Company::where('nom', 'JobCorp')->exists())->toBeTrue();
    expect(Candidat::where('lastname', 'Martin')->exists())->toBeTrue();
});

test('un éditeur ne peut ni modifier ni supprimer une entreprise', function () {
    $company = Company::factory()->create(['nom' => 'JobCorp']);
    $this->actingAs(User::factory()->editeur()->create());

    $this->get(route('entreprises.edit', $company))->assertForbidden();
    $this->put(route('entreprises.update', $company), ['nom' => 'Piratée'])->assertForbidden();
    $this->delete(route('entreprises.destroy', $company))->assertForbidden();

    expect($company->fresh()->nom)->toBe('JobCorp');
});

test('un éditeur ne peut ni modifier ni supprimer un candidat', function () {
    $candidat = Candidat::factory()->create(['lastname' => 'Martin']);
    $this->actingAs(User::factory()->editeur()->create());

    $this->get(route('candidats.edit', $candidat))->assertForbidden();
    $this->put(route('candidats.update', $candidat), ['firstname' => 'X', 'lastname' => 'Piraté'])
        ->assertForbidden();
    $this->delete(route('candidats.destroy', $candidat))->assertForbidden();

    expect($candidat->fresh()->lastname)->toBe('Martin');
});

test('un éditeur ne peut pas retirer les candidatures d\'un compte candidat', function () {
    // La fiche d'un compte candidat et ses candidatures appartiennent au candidat
    $compte = User::factory()->candidat()->create(['name' => 'Lina Martin']);
    $offer = Offer::factory()->create();
    $this->actingAs($compte)->post(route('candidatures.store', $offer));
    $fiche = $compte->fresh()->candidat;

    $this->actingAs(User::factory()->editeur()->create());
    $this->put(route('candidats.update', $fiche), ['firstname' => 'Lina', 'lastname' => 'Martin', 'offers' => []])
        ->assertForbidden();
    $this->delete(route('candidats.destroy', $fiche))->assertForbidden();

    $this->assertModelExists($fiche);
    expect($fiche->offers()->count())->toBe(1);
});

test('un éditeur ne voit pas les boutons Modifier et Supprimer', function () {
    $offer = Offer::factory()->create();
    $candidat = Candidat::factory()->create();
    $this->actingAs(User::factory()->editeur()->create());

    $this->get(route('entreprises.index'))
        ->assertSee('Ajouter une entreprise')
        ->assertDontSee('Modifier')
        ->assertDontSee('Supprimer');
    $this->get(route('entreprises.show', $offer->company))->assertDontSee('Modifier');

    $this->get(route('candidats.index'))
        ->assertSee('Ajouter un candidat')
        ->assertDontSee('Modifier')
        ->assertDontSee('Supprimer');
    $this->get(route('candidats.show', $candidat))->assertDontSee('Modifier');
});

// ---------- Admin ----------

test('un admin voit les boutons Modifier et Supprimer', function () {
    Company::factory()->create();
    Candidat::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('entreprises.index'))->assertSee('Modifier')->assertSee('Supprimer');
    $this->get(route('candidats.index'))->assertSee('Modifier')->assertSee('Supprimer');
});

test('un admin modifie et supprime une entreprise et un candidat', function () {
    $company = Company::factory()->create();
    $candidat = Candidat::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->put(route('entreprises.update', $company), ['nom' => 'JobCorp SAS'])->assertSessionHas('success');
    $this->put(route('candidats.update', $candidat), ['firstname' => 'Nabil', 'lastname' => 'Martin'])
        ->assertSessionHas('success');

    expect($company->fresh()->nom)->toBe('JobCorp SAS');
    expect($candidat->fresh()->lastname)->toBe('Martin');

    $this->delete(route('candidats.destroy', $candidat))->assertSessionHas('success');
    $this->delete(route('entreprises.destroy', $company))->assertSessionHas('success');

    $this->assertModelMissing($candidat);
    $this->assertModelMissing($company);
});
