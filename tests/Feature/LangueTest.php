<?php

// L'interface est en français : pages du starter kit (lang/fr.json)
// et messages de validation (lang/fr/validation.php).

use App\Models\User;
use Illuminate\Support\Js;

test('la page de connexion est en français', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Connectez-vous à votre compte')
        ->assertSee('Mot de passe')
        ->assertDontSee('Log in to your account');
});

test('la page d\'inscription est en français', function () {
    $this->get(route('register'))
        ->assertOk()
        ->assertSee('Créer un compte')
        ->assertDontSee('Create an account');
});

test('les messages de validation sont en français', function () {
    $this->post(route('register.store'), ['name' => '', 'email' => 'pas-un-email'])
        ->assertSessionHasErrors([
            'name' => 'Le champ nom est obligatoire.',
            'email' => 'Le champ adresse e-mail doit être une adresse e-mail valide.',
        ]);
});

test('un mauvais mot de passe donne un message en français', function () {
    $this->post(route('login.store'), ['email' => 'inconnu@example.com', 'password' => 'faux'])
        ->assertSessionHasErrors(['email' => 'Ces identifiants ne correspondent à aucun compte.']);
});

test('les pages d\'erreur de Laravel sont en français', function () {
    // Seule la page 403 est propre au projet : les autres viennent du framework (__('Not Found')…)
    $this->get('/page-qui-n-existe-pas')
        ->assertNotFound()
        ->assertSee('Page introuvable')
        ->assertDontSee('Not Found');
});

test('les erreurs des clés d\'accès sont en français', function () {
    // Le texte est posé en JavaScript (@js) : on cherche sa forme échappée.
    $erreur = Js::from('La clé d\'accès n\'a pas pu être utilisée. Réessayez.')->toHtml();
    $existe = Js::from('Cet appareil est déjà enregistré comme clé d\'accès.')->toHtml();

    // Connexion : avant, le message anglais de @laravel/passkeys (e.message) s'affichait
    $this->get(route('login'))
        ->assertOk()
        ->assertSee($erreur, false)
        ->assertDontSee('e.message', false);

    $this->actingAs(User::factory()->create())
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertOk()
        ->assertSee($erreur, false)
        ->assertSee($existe, false)
        ->assertDontSee('e.message', false);
});

test('les libellés lus par un lecteur d\'écran sont en français', function () {
    // Ces libellés viennent des composants Flux : ils ne se voient pas à l'écran,
    // mais un lecteur d'écran les annonce.
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Afficher ou masquer le mot de passe')
        ->assertDontSee('Toggle password visibility');

    $this->actingAs(User::factory()->create())
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Afficher ou masquer le menu')
        ->assertSee('Fermer la fenêtre')
        ->assertDontSee('Toggle sidebar')
        ->assertDontSee('Close modal');
});
