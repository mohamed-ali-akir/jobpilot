<?php

// API : connexion par jeton Sanctum (login, logout, me)

use App\Models\User;

// Connexion comme Postman, renvoie le jeton
function jetonApi(string $email): string
{
    return test()->postJson('/api/login', ['email' => $email, 'password' => 'password'])
        ->assertOk()
        ->json('token');
}

test('login renvoie un jeton ; /me renvoie le compte sans mot de passe', function () {
    $user = User::factory()->create();
    $jeton = jetonApi($user->email);

    $this->getJson('/api/me', ['Authorization' => "Bearer $jeton"])
        ->assertOk()
        ->assertJsonPath('email', $user->email)
        ->assertJsonMissingPath('password');
});

test('/me sans jeton : 401', function () {
    $this->getJson('/api/me')->assertUnauthorized();
});

test('mauvais mot de passe : 401 « Identifiants incorrects »', function () {
    $user = User::factory()->create();

    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'faux'])
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Identifiants incorrects');
});

test('/logout révoque le jeton', function () {
    $user = User::factory()->create();
    $jeton = jetonApi($user->email);

    $this->postJson('/api/logout', [], ['Authorization' => "Bearer $jeton"])->assertNoContent();
    app('auth')->forgetGuards();
    $this->getJson('/api/me', ['Authorization' => "Bearer $jeton"])->assertUnauthorized();
});

test('429 au 6e essai de connexion en une minute', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $i) {
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'faux'])->assertUnauthorized();
    }
    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'faux'])->assertStatus(429);
});
