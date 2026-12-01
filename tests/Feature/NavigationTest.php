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

test('le menu du compte est le même sur ordinateur et sur mobile', function () {
    $user = User::factory()->create();

    // Un seul composant (user-menu-items) sert aux deux menus : chacun a ses réglages et sa déconnexion
    $page = $this->actingAs($user)->get(route('dashboard'))->assertOk()->getContent();

    expect(substr_count($page, 'data-test="logout-button"'))->toBe(2)
        ->and(substr_count($page, route('profile.edit')))->toBeGreaterThanOrEqual(2)
        ->and(substr_count($page, e($user->email)))->toBeGreaterThanOrEqual(2);
});

test('le menu du compte de la barre latérale garde ses classes', function () {
    // class="hidden lg:block" était ignorée : le composant ne transmettait pas ses attributs
    $page = $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk()->getContent();

    expect($page)->toMatch('/<ui-dropdown[^>]*class="hidden lg:block"[^>]*>\s*<[^>]*data-test="sidebar-menu-button"/');
});
