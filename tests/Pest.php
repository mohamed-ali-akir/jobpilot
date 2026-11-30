<?php

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * Les données d'une offre valide, partagées par les tests qui en créent une.
 * Chaque test remplace seulement ce qui l'intéresse (ex. un salaire trop grand).
 *
 * @param  array<string, mixed>  $remplacements
 * @return array<string, mixed>
 */
function donneesOffre(array $remplacements = []): array
{
    return [
        'name' => 'Développeur Laravel',
        'company_id' => $remplacements['company_id'] ?? Company::factory()->create()->id,
        'type_contrat' => 'CDI',
        'date_debut' => '2026-12-01',
        'salaire' => 2500,
        'address' => 'Dijon',
        ...$remplacements,
    ];
}
