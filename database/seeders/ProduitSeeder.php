<?php

namespace Database\Seeders;

use App\Models\Produit;
use App\Models\Stock;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProduitSeeder extends Seeder
{
    public function run(): void
    {
        $produits = [
            // -------------------------------------------------------
            // ALIMENTATION DE BASE
            // -------------------------------------------------------
            [
                'nom'               => 'Sac de riz 25kg',
                'code_barre'        => 'RIZ-25-001',
                'categorie'         => 'Alimentation',
                'prix_achat'        => 12000,
                'prix_vente_detail' => 15000,
                'prix_vente_gros'   => 13500,
                'seuil_gros'        => 5,
                'seuil_alerte'      => 10,
                'unite'             => 'sac',
                'quantite_initiale' => 50,
            ],
            [
                'nom'               => 'Sac de sucre 50kg',
                'code_barre'        => 'SUC-50-001',
                'categorie'         => 'Alimentation',
                'prix_achat'        => 25000,
                'prix_vente_detail' => 29000,
                'prix_vente_gros'   => 27000,
                'seuil_gros'        => 3,
                'seuil_alerte'      => 5,
                'unite'             => 'sac',
                'quantite_initiale' => 20,
            ],
            [
                'nom'               => 'Huile végétale 5L',
                'code_barre'        => 'HUI-5L-001',
                'categorie'         => 'Alimentation',
                'prix_achat'        => 4500,
                'prix_vente_detail' => 5500,
                'prix_vente_gros'   => 5000,
                'seuil_gros'        => 6,
                'seuil_alerte'      => 12,
                'unite'             => 'bidon',
                'quantite_initiale' => 80,
            ],
            [
                'nom'               => 'Lait en poudre 400g',
                'code_barre'        => 'LAI-400-001',
                'categorie'         => 'Alimentation',
                'prix_achat'        => 2500,
                'prix_vente_detail' => 3200,
                'prix_vente_gros'   => 2900,
                'seuil_gros'        => 12,
                'seuil_alerte'      => 15,
                'unite'             => 'boîte',
                'quantite_initiale' => 120,
            ],
            [
                'nom'               => 'Pâtes alimentaires 500g',
                'code_barre'        => 'PAT-500-001',
                'categorie'         => 'Alimentation',
                'prix_achat'        => 450,
                'prix_vente_detail' => 650,
                'prix_vente_gros'   => 550,
                'seuil_gros'        => 20,
                'seuil_alerte'      => 30,
                'unite'             => 'paquet',
                'quantite_initiale' => 200,
            ],
            [
                'nom'               => 'Tomate concentrée 400g',
                'code_barre'        => 'TOM-400-001',
                'categorie'         => 'Alimentation',
                'prix_achat'        => 800,
                'prix_vente_detail' => 1100,
                'prix_vente_gros'   => 950,
                'seuil_gros'        => 12,
                'seuil_alerte'      => 20,
                'unite'             => 'boîte',
                'quantite_initiale' => 150,
            ],

            // -------------------------------------------------------
            // BOISSONS
            // -------------------------------------------------------
            [
                'nom'               => 'Eau minérale 1.5L (pack 6)',
                'code_barre'        => 'EAU-15-006',
                'categorie'         => 'Boissons',
                'prix_achat'        => 1500,
                'prix_vente_detail' => 2000,
                'prix_vente_gros'   => 1800,
                'seuil_gros'        => 5,
                'seuil_alerte'      => 10,
                'unite'             => 'pack',
                'quantite_initiale' => 60,
            ],
            [
                'nom'               => 'Boisson gazeuse 1.5L',
                'code_barre'        => 'BOI-15-001',
                'categorie'         => 'Boissons',
                'prix_achat'        => 900,
                'prix_vente_detail' => 1300,
                'prix_vente_gros'   => 1100,
                'seuil_gros'        => 12,
                'seuil_alerte'      => 24,
                'unite'             => 'bouteille',
                'quantite_initiale' => 100,
            ],
            [
                'nom'               => 'Jus d\'orange 1L',
                'code_barre'        => 'JUS-1L-001',
                'categorie'         => 'Boissons',
                'prix_achat'        => 1200,
                'prix_vente_detail' => 1700,
                'prix_vente_gros'   => 1500,
                'seuil_gros'        => 6,
                'seuil_alerte'      => 12,
                'unite'             => 'bouteille',
                'quantite_initiale' => 45,
            ],

            // -------------------------------------------------------
            // HYGIÈNE & ENTRETIEN
            // -------------------------------------------------------
            [
                'nom'               => 'Savon de toilette 100g',
                'code_barre'        => 'SAV-100-001',
                'categorie'         => 'Hygiène',
                'prix_achat'        => 250,
                'prix_vente_detail' => 400,
                'prix_vente_gros'   => 350,
                'seuil_gros'        => 24,
                'seuil_alerte'      => 30,
                'unite'             => 'pièce',
                'quantite_initiale' => 180,
            ],
            [
                'nom'               => 'Détergent 1kg',
                'code_barre'        => 'DET-1K-001',
                'categorie'         => 'Entretien',
                'prix_achat'        => 1500,
                'prix_vente_detail' => 2000,
                'prix_vente_gros'   => 1800,
                'seuil_gros'        => 6,
                'seuil_alerte'      => 10,
                'unite'             => 'paquet',
                'quantite_initiale' => 70,
            ],
            [
                'nom'               => 'Papier hygiénique (lot 4)',
                'code_barre'        => 'PAP-4-001',
                'categorie'         => 'Hygiène',
                'prix_achat'        => 800,
                'prix_vente_detail' => 1200,
                'prix_vente_gros'   => 1000,
                'seuil_gros'        => 10,
                'seuil_alerte'      => 15,
                'unite'             => 'lot',
                'quantite_initiale' => 90,
            ],
            [
                'nom'               => 'Eau de javel 1L',
                'code_barre'        => 'JAV-1L-001',
                'categorie'         => 'Entretien',
                'prix_achat'        => 500,
                'prix_vente_detail' => 800,
                'prix_vente_gros'   => 700,
                'seuil_gros'        => 12,
                'seuil_alerte'      => 20,
                'unite'             => 'bouteille',
                'quantite_initiale' => 110,
            ],

            // -------------------------------------------------------
            // FOURNITURES SCOLAIRES
            // -------------------------------------------------------
            [
                'nom'               => 'Cahier 200 pages',
                'code_barre'        => 'CAH-200-001',
                'categorie'         => 'Scolaire',
                'prix_achat'        => 200,
                'prix_vente_detail' => 350,
                'prix_vente_gros'   => 300,
                'seuil_gros'        => 20,
                'seuil_alerte'      => 25,
                'unite'             => 'pièce',
                'quantite_initiale' => 300,
            ],
            [
                'nom'               => 'Stylo à bille bleu',
                'code_barre'        => 'STY-BL-001',
                'categorie'         => 'Scolaire',
                'prix_achat'        => 50,
                'prix_vente_detail' => 100,
                'prix_vente_gros'   => 80,
                'seuil_gros'        => 50,
                'seuil_alerte'      => 40,
                'unite'             => 'pièce',
                'quantite_initiale' => 500,
            ],
            [
                'nom'               => 'Cartable scolaire',
                'code_barre'        => 'CAR-001',
                'categorie'         => 'Scolaire',
                'prix_achat'        => 3500,
                'prix_vente_detail' => 5000,
                'prix_vente_gros'   => 4500,
                'seuil_gros'        => 5,
                'seuil_alerte'      => 5,
                'unite'             => 'pièce',
                'quantite_initiale' => 15,
            ],

            // -------------------------------------------------------
            // PRODUIT SANS PRIX DE GROS (exemple)
            // -------------------------------------------------------
            [
                'nom'               => 'Allumettes (boîte)',
                'code_barre'        => 'ALL-001',
                'categorie'         => 'Divers',
                'prix_achat'        => 25,
                'prix_vente_detail' => 50,
                'prix_vente_gros'   => null, // pas de prix de gros
                'seuil_gros'        => 10,
                'seuil_alerte'      => 20,
                'unite'             => 'boîte',
                'quantite_initiale' => 250,
            ],

            // -------------------------------------------------------
            // PRODUIT VOLONTAIREMENT EN ALERTE (pour tester)
            // -------------------------------------------------------
            [
                'nom'               => 'Bougie de ménage',
                'code_barre'        => 'BOU-001',
                'categorie'         => 'Divers',
                'prix_achat'        => 100,
                'prix_vente_detail' => 200,
                'prix_vente_gros'   => 170,
                'seuil_gros'        => 20,
                'seuil_alerte'      => 10,
                'unite'             => 'pièce',
                'quantite_initiale' => 8, // sous le seuil → alerte
            ],
        ];

        // foreach ($produits as $data) {
        //     $quantiteInitiale = $data['quantite_initiale'];
        //     unset($data['quantite_initiale']);

        //     $produit = Produit::create([
        //         'uuid'              => (string) Str::uuid(),
        //         'nom'               => $data['nom'],
        //         'code_barre'        => $data['code_barre'],
        //         'categorie'         => $data['categorie'],
        //         'prix_achat'        => $data['prix_achat'],
        //         'prix_vente_detail' => $data['prix_vente_detail'],
        //         'prix_vente_gros'   => $data['prix_vente_gros'],
        //         'seuil_gros'        => $data['seuil_gros'],
        //         'seuil_alerte'      => $data['seuil_alerte'],
        //         'unite'             => $data['unite'],
        //         'actif'             => true,
        //         'is_synced'         => true,
        //     ]);

        //     // Créer l'enregistrement de stock
        //     Stock::create([
        //         'produit_id' => $produit->id,
        //         'quantite'   => $quantiteInitiale,
        //     ]);
        // }


    foreach ($produits as $data) {

        $quantiteInitiale = $data['quantite_initiale'];
        unset($data['quantite_initiale']);

        // Image du produit
        $imagePath = null;

        if (config('app.env') === 'local') {

            $url = 'https://picsum.photos/seed/'
                . urlencode($data['nom'])
                . '/300/300';

            try {
                $contenu = file_get_contents($url);

                if ($contenu !== false) {
                    $chemin = 'produits/' . Str::slug($data['nom']) . '.jpg';

                    Storage::disk('public')->put($chemin, $contenu);

                    $imagePath = $chemin;
                }

            } catch (\Throwable $e) {
                $this->command->warn(
                    "Image non téléchargée : {$data['nom']}"
                );
            }
        }

        $produit = Produit::create([
            'uuid'              => (string) Str::uuid(),
            'nom'               => $data['nom'],
            'code_barre'        => $data['code_barre'],
            'categorie'         => $data['categorie'],
            'prix_achat'        => $data['prix_achat'],
            'prix_vente_detail' => $data['prix_vente_detail'],
            'prix_vente_gros'   => $data['prix_vente_gros'],
            'seuil_gros'        => $data['seuil_gros'],
            'seuil_alerte'      => $data['seuil_alerte'],
            'unite'             => $data['unite'],
            'image_path'        => $imagePath,
            'actif'             => true,
            'is_synced'         => true,
        ]);

        Stock::create([
            'produit_id' => $produit->id,
            'quantite'   => $quantiteInitiale,
        ]);
    }


        $this->command->info('✅ ' . count($produits) . ' produits créés avec leur stock initial.');
    }
}
