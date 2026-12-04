<?php

use App\Models\User;
use Livewire\Livewire;

test('profile page is displayed', function () {
    $this->actingAs($user = User::factory()->create());

    $this->get(route('profile.edit'))->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.profile')
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    $user->refresh();

    expect($user->name)->toEqual('Test User');
    expect($user->email)->toEqual('test@example.com');
    expect($user->email_verified_at)->toBeNull();
});

test('l\'e-mail du profil est enregistré en minuscules, comme à l\'inscription', function () {
    User::factory()->create(['email' => 'pris@example.com']);
    $user = User::factory()->create(['password' => 'password']);
    $this->actingAs($user);

    // Un doublon qui ne diffère que par les majuscules est refusé
    Livewire::test('pages::settings.profile')
        ->set('name', $user->name)
        ->set('email', 'Pris@Example.com')
        ->call('updateProfileInformation')
        ->assertHasErrors(['email' => 'unique']);

    Livewire::test('pages::settings.profile')
        ->set('name', $user->name)
        ->set('email', 'Nouvelle.Adresse@Example.com')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    expect($user->refresh()->email)->toBe('nouvelle.adresse@example.com');

    // Fortify met l'identifiant en minuscules à la connexion : le compte doit rester joignable
    auth()->logout();
    $this->post(route('login.store'), ['email' => 'Nouvelle.Adresse@Example.com', 'password' => 'password']);
    $this->assertAuthenticatedAs($user);
});

test('email verification status is unchanged when email address is unchanged', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.profile')
        ->set('name', 'Test User')
        ->set('email', $user->email)
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'password')
        ->call('deleteUser');

    $response
        ->assertHasNoErrors()
        ->assertRedirect('/');

    expect($user->fresh())->toBeNull();
    expect(auth()->check())->toBeFalse();
});

test('the last admin cannot delete their account', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'password')
        ->call('deleteUser')
        ->assertHasErrors(['compte'])
        ->assertSee('seul administrateur');

    expect($admin->fresh())->not->toBeNull();
    expect(auth()->check())->toBeTrue();
});

test('an admin can delete their account when another admin remains', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->admin()->create();

    $this->actingAs($admin);

    Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'password')
        ->call('deleteUser')
        ->assertHasNoErrors()
        ->assertRedirect('/');

    expect($admin->fresh())->toBeNull();
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'wrong-password')
        ->call('deleteUser');

    $response->assertHasErrors(['password']);

    expect($user->fresh())->not->toBeNull();
});
