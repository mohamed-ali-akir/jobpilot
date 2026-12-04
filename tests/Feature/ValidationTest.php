<?php

// Règles de validation ajoutées après l'audit et page de détail d'une offre.

use App\Models\Candidat;
use App\Models\Offer;
use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('un salaire trop grand est refusé', function () {
    $this->actingAs($this->admin)->post(route('offres.store'), donneesOffre(['salaire' => 99999999999]))
        ->assertSessionHasErrors(['salaire' => 'Le salaire mensuel ne peut pas dépasser 100 000 €.']);

    expect(Offer::count())->toBe(0);
});

test('une offre cochée deux fois ou inexistante est refusée pour un candidat', function () {
    $offer = Offer::factory()->create();
    $this->actingAs($this->admin);

    $this->post(route('candidats.store'), [
        'firstname' => 'Nabil', 'lastname' => 'Martin', 'offers' => [$offer->id, $offer->id],
    ])->assertSessionHasErrors('offers.0');

    $this->post(route('candidats.store'), [
        'firstname' => 'Nabil', 'lastname' => 'Martin', 'offers' => [999],
    ])->assertSessionHasErrors(['offers.0' => 'Une des offres sélectionnées n\'existe pas.']);

    expect(Candidat::count())->toBe(0);
});

test('une liste d\'offres envoyée en texte revient au formulaire avec un message', function () {
    $this->withoutVite();
    Offer::factory()->create();

    // Requête forgée : « offers » en texte au lieu d'un tableau. Le formulaire, réaffiché
    // avec l'ancienne saisie, plantait (in_array sur une chaîne) au lieu de montrer l'erreur.
    $this->actingAs($this->admin)
        ->from(route('candidats.create'))
        ->followingRedirects()
        ->post(route('candidats.store'), ['firstname' => 'Nabil', 'lastname' => 'Martin', 'offers' => 'abc'])
        ->assertOk()
        ->assertSee('La liste des offres n&#039;est pas valide.', false);

    expect(Candidat::count())->toBe(0);
});

test('un candidat peut être enregistré sans aucune offre', function () {
    $this->actingAs($this->admin)
        ->post(route('candidats.store'), ['firstname' => 'Nabil', 'lastname' => 'Martin'])
        ->assertSessionHas('success');

    expect(Candidat::firstWhere('lastname', 'Martin')->offers)->toHaveCount(0);
});

test('la liste des candidats d\'une offre n\'est chargée que pour un éditeur ou un admin', function () {
    $offer = Offer::factory()->create();
    $offer->candidats()->attach(Candidat::factory()->create(['lastname' => 'Secret']));

    // Invité et visiteur : la relation n'est pas chargée et le nom n'apparaît pas
    $invite = $this->get(route('offres.show', $offer))->assertOk()->assertDontSee('Secret');
    expect($invite->viewData('offer')->relationLoaded('candidats'))->toBeFalse();

    $visiteur = $this->actingAs(User::factory()->create())->get(route('offres.show', $offer));
    expect($visiteur->viewData('offer')->relationLoaded('candidats'))->toBeFalse();

    $admin = $this->actingAs($this->admin)->get(route('offres.show', $offer))->assertSee('Secret');
    expect($admin->viewData('offer')->relationLoaded('candidats'))->toBeTrue();
});

test('un candidat voit la date de sa candidature sur la page de l\'offre', function () {
    $user = User::factory()->candidat()->create();
    $offer = Offer::factory()->create();
    $this->actingAs($user)->post(route('candidatures.store', $offer));

    $this->actingAs($user->fresh())->get(route('offres.show', $offer))
        ->assertOk()
        ->assertSee('Vous avez postulé le '.now()->format('d/m/Y'))
        ->assertSee('Retirer ma candidature');
});
