<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class UniteSeeder extends Seeder
{
  /**
   * Run the database seeds.
   */
  public function run(): void
  {
    $unites = [
      ['nom' => 'Pièce', 'reference' => 'UNT-001', 'description' => 'Unité de vente individuelle'],
      ['nom' => 'Carton', 'reference' => 'UNT-002', 'description' => 'Conditionnement en carton'],
      ['nom' => 'Paquet', 'reference' => 'UNT-003', 'description' => 'Conditionnement en paquet'],
      ['nom' => 'Kilogramme', 'reference' => 'UNT-004', 'description' => 'Unité de mesure de poids'],
      ['nom' => 'Gramme', 'reference' => 'UNT-005', 'description' => 'Unité de mesure de poids'],
      ['nom' => 'Litre', 'reference' => 'UNT-006', 'description' => 'Unité de mesure de volume'],
      ['nom' => 'Millilitre', 'reference' => 'UNT-007', 'description' => 'Unité de mesure de volume'],
      ['nom' => 'Boîte', 'reference' => 'UNT-008', 'description' => 'Conditionnement en boîte'],
      ['nom' => 'Bouteille', 'reference' => 'UNT-009', 'description' => 'Conditionnement en bouteille'],
      ['nom' => 'Douzaine', 'reference' => 'UNT-010', 'description' => 'Ensemble de douze pièces'],
    ];

    foreach ($unites as $unite) {
      \App\Models\Unite::updateOrCreate(
        ['reference' => $unite['reference']],
        [...$unite, 'actif' => true]
      );
    }

    $this->command->info('✅ ' . count($unites) . ' unités créées');
  }
}
