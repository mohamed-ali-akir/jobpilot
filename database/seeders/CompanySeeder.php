<?php

namespace Database\Seeders;

use App\Models\Company;
use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Noms fictifs : aucune marque réelle dans les données de démonstration.
        foreach (['Brico Horizon', 'Maison Lumière', 'Logistique Nébuleuse', 'Boulangerie Atlas'] as $nom) {
            Company::create(['nom' => $nom]);
        }
    }
}
