<?php

/*
| Vérifie automatiquement la matrice des droits de la séance 6b :
|
| Action                    | Invité | Visiteur | Éditeur    | Admin
| Voir la liste / le détail |   ✅   |    ✅    |     ✅     |  ✅
| Accéder à son profil      |   ❌   |    ✅    |     ✅     |  ✅
| Créer une offre           |   ❌   |    ❌    |     ✅     |  ✅
| Modifier une offre        |   ❌   |    ❌    | Ses offres | Toutes
| Supprimer une offre       |   ❌   |    ❌    |     ❌     |  ✅
| Gérer les rôles           |   ❌   |    ❌    |     ❌     |  ✅
*/

use App\Enums\Role;
use App\Models\Candidat;
use App\Models\Offer;
use App\Models\User;

// donneesOffre() est dans tests/Pest.php

// ---------- Invité ----------

test('un invité voit la liste et le détail des offres', function () {
    $offer = Offer::factory()->create();

    $this->get(route('offres.index'))->assertOk()->assertSee($offer->name);
    $this->get(route('offres.show', $offer))->assertOk();
});

test('un invité est redirigé vers le login pour toute action protégée', function () {
    $offer = Offer::factory()->create();

    $this->get(route('profil'))->assertRedirect(route('login'));
    $this->get(route('offres.create'))->assertRedirect(route('login'));
    $this->post(route('offres.store'), donneesOffre())->assertRedirect(route('login'));
    $this->get(route('offres.edit', $offer))->assertRedirect(route('login'));
    $this->delete(route('offres.destroy', $offer))->assertRedirect(route('login'));
    $this->get(route('admin.users.index'))->assertRedirect(route('login'));

    $this->assertModelExists($offer);
});

test('un invité ne voit aucun bouton d\'action', function () {
    $offer = Offer::factory()->create();

    $this->get(route('offres.index'))
        ->assertDontSee('Ajouter une offre')
        ->assertDontSee('Modifier')
        ->assertDontSee('Supprimer');

    $this->get(route('offres.show', $offer))
        ->assertDontSee('Modifier')
        ->assertDontSee('Candidats (');
});

// ---------- Visiteur ----------

test('un visiteur accède à son profil', function () {
    $visiteur = User::factory()->create();

    $this->actingAs($visiteur)->get(route('profil'))->assertOk()->assertSee('Visiteur');
});

test('un visiteur ne peut ni créer, ni modifier, ni supprimer une offre', function () {
    $offer = Offer::factory()->create();
    $this->actingAs(User::factory()->create());

    $this->get(route('offres.create'))->assertForbidden();
    $this->post(route('offres.store'), donneesOffre())->assertForbidden();
    $this->get(route('offres.edit', $offer))->assertForbidden();
    $this->put(route('offres.update', $offer), donneesOffre())->assertForbidden();
    $this->delete(route('offres.destroy', $offer))->assertForbidden();

    $this->assertModelExists($offer);
});

test('un visiteur ne voit pas les boutons de création, modification et suppression', function () {
    $offer = Offer::factory()->create();
    $this->actingAs(User::factory()->create());

    $this->get(route('offres.index'))
        ->assertDontSee('Ajouter une offre')
        ->assertDontSee('Modifier')
        ->assertDontSee('Supprimer');
});

test('un visiteur n\'accède ni aux entreprises, ni aux candidats, ni à l\'administration', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('entreprises.index'))->assertForbidden();
    $this->get(route('candidats.index'))->assertForbidden();
    $this->get(route('admin.users.index'))->assertForbidden();
});

// ---------- Éditeur ----------

test('un éditeur crée une offre dont il devient l\'auteur', function () {
    $editeur = User::factory()->editeur()->create();

    $this->actingAs($editeur)
        ->post(route('offres.store'), donneesOffre())
        ->assertRedirect(route('offres.index'));

    expect(Offer::firstWhere('name', 'Développeur Laravel')->user_id)->toBe($editeur->id);
});

test('l\'auteur d\'une offre ne peut pas être forcé par le formulaire', function () {
    $editeur = User::factory()->editeur()->create();
    $autre = User::factory()->editeur()->create();

    $this->actingAs($editeur)
        ->post(route('offres.store'), [...donneesOffre(), 'user_id' => $autre->id]);

    expect(Offer::firstWhere('name', 'Développeur Laravel')->user_id)->toBe($editeur->id);
});

test('un éditeur modifie ses propres offres', function () {
    $editeur = User::factory()->editeur()->create();
    $offer = Offer::factory()->for($editeur)->create();

    $this->actingAs($editeur);
    $this->get(route('offres.edit', $offer))->assertOk();
    $this->put(route('offres.update', $offer), [...donneesOffre(), 'name' => 'Titre modifié'])
        ->assertRedirect(route('offres.index'));

    expect($offer->fresh()->name)->toBe('Titre modifié');
});

test('un éditeur ne modifie pas l\'offre d\'un autre éditeur', function () {
    $auteur = User::factory()->editeur()->create();
    $offer = Offer::factory()->for($auteur)->create();

    $this->actingAs(User::factory()->editeur()->create());
    $this->get(route('offres.edit', $offer))->assertForbidden();
    $this->put(route('offres.update', $offer), donneesOffre())->assertForbidden();
});

test('un éditeur ne peut pas supprimer une offre, même la sienne', function () {
    $editeur = User::factory()->editeur()->create();
    $offer = Offer::factory()->for($editeur)->create();

    $this->actingAs($editeur)
        ->delete(route('offres.destroy', $offer))
        ->assertForbidden();

    $this->assertModelExists($offer);
});

test('« Mes offres » n\'affiche que les offres de l\'éditeur', function () {
    $editeur = User::factory()->editeur()->create();
    Offer::factory()->for($editeur)->create(['name' => 'Mon offre à moi']);
    Offer::factory()->for(User::factory()->editeur())->create(['name' => 'Offre d\'un collègue']);

    $this->actingAs($editeur)
        ->get(route('offres.mine'))
        ->assertOk()
        ->assertSee('Mon offre à moi')
        ->assertDontSee('Offre d\'un collègue');
});

test('un éditeur n\'accède pas à l\'administration', function () {
    $this->actingAs(User::factory()->editeur()->create())
        ->get(route('admin.users.index'))
        ->assertForbidden();
});

// ---------- Admin ----------

test('un admin modifie n\'importe quelle offre', function () {
    $offer = Offer::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('offres.edit', $offer))
        ->assertOk();

    // L'offre d'un autre auteur est vraiment modifiée, pas seulement son formulaire affiché
    $this->put(route('offres.update', $offer), donneesOffre(['name' => 'Titre changé par l\'admin']))
        ->assertRedirect(route('offres.index'));
    expect($offer->fresh()->name)->toBe('Titre changé par l\'admin');
});

test('un admin peut supprimer une offre', function () {
    $offer = Offer::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('offres.destroy', $offer))
        ->assertRedirect(route('offres.index'));

    $this->assertModelMissing($offer);
});

test('un admin change le rôle d\'un utilisateur', function () {
    $visiteur = User::factory()->create();

    $this->actingAs(User::factory()->admin()->create());
    $this->get(route('admin.users.index'))->assertOk()->assertSee($visiteur->email)
        // Chaque liste de rôles a un nom pour un lecteur d'écran
        ->assertSee('aria-label="Rôle de '.e($visiteur->name).'"', false)
        // Le rôle part par un bouton, pas au premier changement de la liste
        ->assertSee('aria-label="Enregistrer le rôle de '.e($visiteur->name).'"', false)
        ->assertDontSee('onchange', false);
    $this->patch(route('admin.users.role', $visiteur), ['role' => 'editeur'])
        ->assertSessionHas('success');

    expect($visiteur->fresh()->role)->toBe(Role::Editeur);
});

test('un admin ne peut pas modifier son propre rôle', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->patch(route('admin.users.role', $admin), ['role' => 'visiteur'])
        ->assertSessionHas('error');

    expect($admin->fresh()->role)->toBe(Role::Admin);
});

test('un rôle inexistant est refusé', function () {
    $visiteur = User::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('admin.users.role', $visiteur), ['role' => 'superadmin'])
        ->assertSessionHasErrors('role');

    expect($visiteur->fresh()->role)->toBe(Role::Visiteur);
});

// ---------- Inscription ----------

test('un nouvel inscrit est visiteur, même s\'il envoie un champ role', function () {
    $this->post(route('register.store'), [
        'name' => 'Pirate',
        'email' => 'pirate@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'admin',
    ]);

    expect(User::firstWhere('email', 'pirate@example.com')->role)->toBe(Role::Visiteur);
});

// ---------- Candidat ----------

test('un candidat ne peut ni créer, ni modifier, ni supprimer une offre', function () {
    $offer = Offer::factory()->create();
    $this->actingAs(User::factory()->candidat()->create());

    $this->get(route('offres.mine'))->assertForbidden();
    $this->get(route('offres.create'))->assertForbidden();
    $this->post(route('offres.store'), donneesOffre())->assertForbidden();
    $this->get(route('offres.edit', $offer))->assertForbidden();
    $this->put(route('offres.update', $offer), donneesOffre())->assertForbidden();
    $this->delete(route('offres.destroy', $offer))->assertForbidden();

    $this->assertModelExists($offer);
    expect(Offer::count())->toBe(1);
});

test('un candidat voit les offres et accède à son profil', function () {
    $offer = Offer::factory()->create();
    $this->actingAs(User::factory()->candidat()->create());

    $this->get(route('offres.index'))->assertOk()->assertDontSee('Ajouter une offre');
    $this->get(route('offres.show', $offer))->assertOk()->assertDontSee('Candidats (');
    $this->get(route('profil'))->assertOk()->assertSee('Candidat');
});

// ---------- Gestion des rôles ----------

test('seul un admin peut changer un rôle', function () {
    $cible = User::factory()->create();
    $autres = [
        User::factory()->create(),            // visiteur
        User::factory()->candidat()->create(),
        User::factory()->editeur()->create(),
    ];

    foreach ($autres as $user) {
        $this->actingAs($user)
            ->patch(route('admin.users.role', $cible), ['role' => 'admin'])
            ->assertForbidden();
    }

    // Personne ne peut non plus se donner le rôle admin à soi-même
    $editeur = $autres[2];
    $this->actingAs($editeur)
        ->patch(route('admin.users.role', $editeur), ['role' => 'admin'])
        ->assertForbidden();

    expect($cible->fresh()->role)->toBe(Role::Visiteur);
    expect($editeur->fresh()->role)->toBe(Role::Editeur);
});

test('un admin peut donner chacun des quatre rôles', function () {
    $user = User::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    foreach (Role::cases() as $role) {
        $this->patch(route('admin.users.role', $user), ['role' => $role->value])
            ->assertSessionHas('success');

        expect($user->fresh()->role)->toBe($role);
    }
});

// ---------- Compte dont l'e-mail n'est pas vérifié ----------

test('un compte non vérifié est renvoyé vers la vérification de l\'e-mail', function () {
    $offer = Offer::factory()->create();
    $verification = route('verification.notice');

    // Même un admin doit d'abord vérifier son e-mail
    $this->actingAs(User::factory()->admin()->unverified()->create());

    $this->get(route('dashboard'))->assertRedirect($verification);
    $this->get(route('offres.create'))->assertRedirect($verification);
    $this->post(route('offres.store'), donneesOffre())->assertRedirect($verification);
    $this->delete(route('offres.destroy', $offer))->assertRedirect($verification);
    $this->get(route('entreprises.index'))->assertRedirect($verification);
    $this->get(route('candidats.index'))->assertRedirect($verification);
    $this->get(route('admin.users.index'))->assertRedirect($verification);

    $this->assertModelExists($offer);
    expect(Offer::count())->toBe(1);
});

test('un compte non vérifié voit quand même les offres et son profil', function () {
    $offer = Offer::factory()->create();
    $this->actingAs(User::factory()->unverified()->create());

    $this->get(route('offres.index'))->assertOk();
    $this->get(route('offres.show', $offer))->assertOk();
    $this->get(route('profil'))->assertOk();
});

test('un compte non vérifié ne voit pas de liens qui mènent à la vérification', function () {
    $this->withoutVite();
    $editeur = User::factory()->editeur()->unverified()->create();
    $offer = Offer::factory()->for($editeur)->create();

    // Éditeur non vérifié : ni bouton Modifier, ni « Voir l'entreprise », ni menus réservés
    $this->actingAs($editeur)
        ->get(route('offres.show', $offer))
        ->assertOk()
        ->assertDontSee(route('offres.edit', $offer))
        ->assertDontSee(route('entreprises.show', $offer->company))
        ->assertDontSee(route('entreprises.index'))
        ->assertDontSee(route('offres.mine'));

    // Candidat non vérifié : pas de bouton Postuler ni de « Mes candidatures »
    $this->actingAs(User::factory()->candidat()->unverified()->create())
        ->get(route('offres.show', $offer))
        ->assertOk()
        ->assertDontSee(route('candidatures.store', $offer))
        ->assertDontSee(route('candidatures.index'));

    // Une fois vérifié, l'éditeur retrouve ses liens
    $editeur->markEmailAsVerified();
    $this->actingAs($editeur->fresh())
        ->get(route('offres.show', $offer))
        ->assertSee(route('offres.edit', $offer))
        ->assertSee(route('entreprises.show', $offer->company))
        ->assertSee(route('entreprises.index'));
});

test('un admin non vérifié ne voit pas les candidats d\'une offre', function () {
    $this->withoutVite();
    $offer = Offer::factory()->create();
    $offer->candidats()->attach(Candidat::factory()->create(['firstname' => 'Inès', 'lastname' => 'Garnier']));

    // La page de l'offre est publique : seule la liste des candidats demande un e-mail vérifié
    $this->actingAs(User::factory()->admin()->unverified()->create())
        ->get(route('offres.show', $offer))
        ->assertOk()
        ->assertDontSee('Candidats (')
        ->assertDontSee('Garnier');

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('offres.show', $offer))
        ->assertSee('Candidats (1)')
        ->assertSee('Garnier');
});
