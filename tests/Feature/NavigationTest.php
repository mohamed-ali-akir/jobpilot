<?php

// La barre latérale ne doit plus rien contenir du starter kit Laravel.

use App\Models\User;

test('la navigation ne contient plus les liens du starter kit', function () {
    $this->get(route('offres.index'))
        ->assertOk()
        ->assertDontSee('livewire-starter-kit')
        ->assertDontSee('laravel.com/docs');

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('livewire-starter-kit')
        ->assertDontSee('laravel.com/docs');
});

test('le logo ramène un invité à l\'accueil, pas au tableau de bord', function () {
    // Le tableau de bord demande une connexion : un invité y était renvoyé vers le login
    $this->get(route('offres.index'))
        ->assertOk()
        ->assertSee('href="'.route('home').'"', false)
        ->assertDontSee(route('dashboard'));
});
