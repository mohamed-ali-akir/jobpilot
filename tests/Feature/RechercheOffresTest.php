<?php

// Recherche et filtres sur la liste des offres : ?q= (titre ou entreprise), ?ville=, ?contrat=

use App\Models\Company;
use App\Models\Offer;
use App\Models\User;

function nomsDesOffres($reponse): array
{
    return $reponse->viewData('offers')->pluck('name')->all();
}

test('le texte cherche dans le titre et dans le nom de l\'entreprise', function () {
    $acme = Company::factory()->create(['nom' => 'Acme Logistique']);
    Offer::factory()->for($acme)->create(['name' => 'Cariste']);
    // La factory réutilise une entreprise existante au hasard : on impose une autre entreprise
    Offer::factory()->for(Company::factory())->create(['name' => 'Développeur web']);

    expect(nomsDesOffres($this->get(route('offres.index', ['q' => 'dévelop']))))->toBe(['Développeur web']);
    expect(nomsDesOffres($this->get(route('offres.index', ['q' => 'acme']))))->toBe(['Cariste']);
});

test('la ville filtre sur l\'adresse', function () {
    Offer::factory()->create(['name' => 'Offre Lyon', 'address' => 'Lyon']);
    Offer::factory()->create(['name' => 'Offre Dijon', 'address' => 'Dijon']);

    expect(nomsDesOffres($this->get(route('offres.index', ['ville' => 'lyo']))))->toBe(['Offre Lyon']);
});

test('le type de contrat filtre exactement', function () {
    Offer::factory()->create(['name' => 'Offre CDI', 'type_contrat' => 'CDI']);
    Offer::factory()->create(['name' => 'Offre Stage', 'type_contrat' => 'Stage']);

    expect(nomsDesOffres($this->get(route('offres.index', ['contrat' => 'Stage']))))->toBe(['Offre Stage']);
});

test('les critères se combinent', function () {
    Offer::factory()->create(['name' => 'Vendeur', 'address' => 'Lyon', 'type_contrat' => 'CDI']);
    Offer::factory()->create(['name' => 'Vendeur', 'address' => 'Lyon', 'type_contrat' => 'CDD']);
    Offer::factory()->create(['name' => 'Vendeur', 'address' => 'Paris', 'type_contrat' => 'CDI']);

    $reponse = $this->get(route('offres.index', ['q' => 'vendeur', 'ville' => 'Lyon', 'contrat' => 'CDI']));

    expect($reponse->viewData('offers')->total())->toBe(1);
});

test('sans critère, toutes les offres sont listées', function () {
    Offer::factory()->count(3)->create();

    expect($this->get(route('offres.index', ['q' => '', 'ville' => '', 'contrat' => '']))
        ->viewData('offers')->total())->toBe(3);
});

test('les caractères % et _ sont cherchés tels quels', function () {
    Offer::factory()->create(['name' => 'Remise 50% garantie']);
    Offer::factory()->create(['name' => 'Remise 500 garantie']);

    expect(nomsDesOffres($this->get(route('offres.index', ['q' => '50%']))))->toBe(['Remise 50% garantie']);
    expect($this->get(route('offres.index', ['q' => '%']))->viewData('offers')->total())->toBe(1);
});

test('une apostrophe dans la recherche ne casse rien', function () {
    Offer::factory()->create(['name' => 'Agent d\'accueil']);

    expect(nomsDesOffres($this->get(route('offres.index', ['q' => "d'acc"]))))->toBe(['Agent d\'accueil']);
    $this->get(route('offres.index', ['q' => "' OR 1=1 --"]))->assertOk();
});

test('un type de contrat inconnu est ignoré, sans redirection', function () {
    Offer::factory()->create(['name' => 'Offre CDI', 'type_contrat' => 'CDI']);
    Offer::factory()->create(['name' => 'Offre CDD', 'type_contrat' => 'CDD']);

    $reponse = $this->get(route('offres.index', ['contrat' => 'Bénévolat']));

    $reponse->assertOk();
    expect($reponse->viewData('filtres')['contrat'])->toBe('')
        ->and(nomsDesOffres($reponse))->toHaveCount(2);
});

test('une saisie trop longue est tronquée à 100 caractères, sans redirection', function () {
    foreach (['q', 'ville'] as $champ) {
        $reponse = $this->get(route('offres.index', [$champ => str_repeat('a', 150)]));

        $reponse->assertOk();
        expect($reponse->viewData('filtres')[$champ])->toBe(str_repeat('a', 100));
    }
});

test('une valeur non textuelle dans l\'URL est ignorée', function () {
    $this->get('/offres?q[]=x&contrat[]=CDI')->assertOk();
});

test('les champs texte du formulaire sont limités à 100 caractères', function () {
    $this->get(route('offres.index'))->assertOk()->assertSee('maxlength="100"', false);
});

test('la saisie est échappée dans le formulaire', function () {
    $this->get(route('offres.index', ['q' => '"><script>alert(1)</script>']))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false);
});

test('les liens de pagination gardent la recherche', function () {
    Offer::factory()->count(12)->create(['address' => 'Lyon']);

    $this->get(route('offres.index', ['ville' => 'Lyon']))
        ->assertOk()
        ->assertSee('ville=Lyon', false);
});

test('« Mes offres » se filtre aussi, sans montrer les offres des autres', function () {
    $editeur = User::factory()->editeur()->create();
    Offer::factory()->for($editeur)->create(['name' => 'Mienne Lyon', 'address' => 'Lyon']);
    Offer::factory()->for($editeur)->create(['name' => 'Mienne Paris', 'address' => 'Paris']);
    // La factory réutilise un éditeur existant au hasard : on impose un autre auteur
    Offer::factory()->for(User::factory()->editeur())->create(['name' => 'Autre Lyon', 'address' => 'Lyon']);

    expect(nomsDesOffres($this->actingAs($editeur)->get(route('offres.mine', ['ville' => 'Lyon']))))
        ->toBe(['Mienne Lyon']);
});

test('un message dit quand rien ne correspond', function () {
    Offer::factory()->create(['address' => 'Lyon']);

    $this->get(route('offres.index', ['ville' => 'Tokyo']))
        ->assertOk()
        ->assertSee('Aucune offre ne correspond à votre recherche.');
});
