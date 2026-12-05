<?php

use App\Models\Company;
use Database\Seeders\CompanySeeder;

it('crée des entreprises fictives, sans marque réelle', function () {
    $this->seed(CompanySeeder::class);

    $noms = Company::pluck('nom')->all();

    expect($noms)->toHaveCount(4)
        ->toContain('Brico Horizon')
        ->not->toContain('Bricoman', 'Leroy Merlin', 'Amazon', 'Boulanger');
});
