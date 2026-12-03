<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\User;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// php artisan jeton:creer admin@jobpilot.test
Artisan::command('jeton:creer {email} {nom=Postman}', function (string $email, string $nom) {
    $user = User::where('email', $email)->firstOrFail();
    $jeton = $user->createToken($nom)->plainTextToken;

    $this->info("Jeton « $nom » créé pour {$user->name} ({$user->role->label()}). Copiez-le, il ne sera plus affiché :");
    $this->line($jeton);
})->purpose("Créer un jeton d'API pour un utilisateur");

// php artisan jeton:liste admin@jobpilot.test
Artisan::command('jeton:liste {email}', function (string $email) {
    $user = User::where('email', $email)->firstOrFail();

    $this->table(
        ['Id', 'Nom', 'Créé le', 'Dernière utilisation', 'Empreinte en base'],
        $user->tokens->map(fn ($jeton) => [
            $jeton->id,
            $jeton->name,
            $jeton->created_at->timezone('Europe/Paris')->format('d/m/Y H:i:s'),
            $jeton->last_used_at?->timezone('Europe/Paris')->format('d/m/Y H:i:s') ?? 'jamais',
            substr($jeton->token, 0, 12).'…',
        ]),
    );
})->purpose("Lister les jetons d'un utilisateur");

// php artisan jeton:revoquer admin@jobpilot.test
Artisan::command('jeton:revoquer {email}', function (string $email) {
    $user = User::where('email', $email)->firstOrFail();
    $nombre = $user->tokens()->delete();

    $this->info("$nombre jeton(s) révoqué(s) pour {$user->name}.");
})->purpose("Révoquer tous les jetons d'un utilisateur");