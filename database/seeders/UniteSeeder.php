<?php

namespace Database\Seeders;

use App\Models\Unite;
use Illuminate\Database\Seeder;

class UniteSeeder extends Seeder
{
    public function run(): void
    {
        $unites = [
            ['nom' => 'Pièce',       'symbole' => 'pc',  'reference' => 'UNT-001', 'description' => 'Unité de vente individuelle'],
            ['nom' => 'Carton',      'symbole' => 'ctn', 'reference' => 'UNT-002', 'description' => 'Conditionnement en carton'],
            ['nom' => 'Paquet',      'symbole' => 'pqt', 'reference' => 'UNT-003', 'description' => 'Conditionnement en paquet'],
            ['nom' => 'Kilogramme',  'symbole' => 'kg',  'reference' => 'UNT-004', 'description' => 'Unité de mesure de poids'],
            ['nom' => 'Gramme',      'symbole' => 'g',   'reference' => 'UNT-005', 'description' => 'Unité de mesure de poids'],
            ['nom' => 'Litre',       'symbole' => 'L',   'reference' => 'UNT-006', 'description' => 'Unité de mesure de volume'],
            ['nom' => 'Millilitre',  'symbole' => 'mL',  'reference' => 'UNT-007', 'description' => 'Unité de mesure de volume'],
            ['nom' => 'Boîte',       'symbole' => 'bte', 'reference' => 'UNT-008', 'description' => 'Conditionnement en boîte'],
            ['nom' => 'Bouteille',   'symbole' => 'btl', 'reference' => 'UNT-009', 'description' => 'Conditionnement en bouteille'],
            ['nom' => 'Douzaine',    'symbole' => 'dz',  'reference' => 'UNT-010', 'description' => 'Ensemble de douze pièces'],
            ['nom' => 'Sac',         'symbole' => 'sac', 'reference' => 'UNT-011', 'description' => 'Conditionnement en sac'],
            ['nom' => 'Bidon',       'symbole' => 'bid', 'reference' => 'UNT-012', 'description' => 'Conditionnement en bidon'],
            ['nom' => 'Sachet',      'symbole' => 'sch', 'reference' => 'UNT-013', 'description' => 'Petit conditionnement en sachet'],
            ['nom' => 'Mètre',       'symbole' => 'm',   'reference' => 'UNT-014', 'description' => 'Unité de mesure de longueur'],
            ['nom' => 'Palette',     'symbole' => 'pal', 'reference' => 'UNT-015', 'description' => 'Conditionnement en palette'],
        ];

        foreach ($unites as $unite) {
            Unite::updateOrCreate(
                ['reference' => $unite['reference']],
                [
                    'nom'         => $unite['nom'],
                    'symbole'     => $unite['symbole'],
                    'description' => $unite['description'],
                    'actif'       => true,
                ]
            );
        }

        $this->command->info('✅ ' . count($unites) . ' unités créées ou mises à jour.');
    }
}
