<?php

// L'interface est en français : pages du starter kit (lang/fr.json)
// et messages de validation (lang/fr/validation.php).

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
