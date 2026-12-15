<?php

namespace Database\Seeders;

use App\Models\Fournisseur;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class FournisseurSeeder extends Seeder
{
    public function run(): void
    {
        Fournisseur::create([
            'uuid'       => (string) Str::uuid(),
            'nom'        => 'Grossiste Pharmaceutique Test',
            'contact'    => 'Jean Kouassi',
            'telephone'  => '+2250700000001',
            'email'      => 'fournisseur@test.com',
            'adresse'    => 'Abidjan, Cocody, Côte d’Ivoire',
            'note'       => 'Fournisseur créé pour les tests.',
            'actif'      => true,
            'is_synced'  => false,
        ]);
    }
}