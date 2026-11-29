<?php

// Les routes qui écrivent en base sont limitées à 60 requêtes par minute et par utilisateur.

use App\Models\Company;
use App\Models\Offer;
use App\Models\User;

test('un admin ne peut pas changer des rôles plus de 60 fois par minute', function () {
    $visiteur = User::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    for ($i = 0; $i < 60; $i++) {
        $this->patch(route('admin.users.role', $visiteur), ['role' => 'editeur'])->assertRedirect();
    }

    $this->patch(route('admin.users.role', $visiteur), ['role' => 'visiteur'])->assertTooManyRequests();
});

test('un éditeur ne peut pas publier plus de 60 offres par minute', function () {
    $donnees = [
        'name' => 'Développeur Laravel',
        'company_id' => Company::factory()->create()->id,
        'type_contrat' => 'CDI',
        'date_debut' => '2026-12-01',
        'salaire' => 2500,
        'address' => 'Dijon',
    ];
    $this->actingAs(User::factory()->editeur()->create());

    for ($i = 0; $i < 60; $i++) {
        $this->post(route('offres.store'), $donnees)->assertRedirect(route('offres.index'));
    }

    $this->post(route('offres.store'), $donnees)->assertTooManyRequests();
    expect(Offer::count())->toBe(60);
});

test('un candidat ne peut pas postuler et se retirer plus de 60 fois par minute', function () {
    $offer = Offer::factory()->create();
    $user = User::factory()->candidat()->create();

    // fresh() : on recharge le compte à chaque requête, comme le ferait une vraie session
    for ($i = 0; $i < 30; $i++) {
        $this->actingAs($user->fresh())->post(route('candidatures.store', $offer))->assertRedirect();
        $this->actingAs($user->fresh())->delete(route('candidatures.destroy', $offer))->assertRedirect();
    }

    $this->actingAs($user->fresh())->post(route('candidatures.store', $offer))->assertTooManyRequests();
});

test('consulter les offres n\'est pas limité', function () {
    Offer::factory()->create();

    for ($i = 0; $i < 61; $i++) {
        $this->get(route('offres.index'))->assertOk();
    }
});
