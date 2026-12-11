<?php

namespace Database\Seeders;

use App\Models\Categorie;
use App\Models\Produit;
use App\Models\Stock;
use App\Models\Unite;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProduitBoissonSeeder extends Seeder
{
    public function run(): void
    {
        // Récupérer les IDs
        $catBoissons = Categorie::where('nom', 'Boissons')->firstOrFail();

        $uniteBouteille = Unite::where('symbole', 'btl')->firstOrFail();
        $unitePack     = Unite::where('symbole', 'pqt')->firstOrFail();
        $uniteCarton   = Unite::where('symbole', 'ctn')->firstOrFail();

        // ============================================================
        // DONNÉES DES BOISSONS
        // ============================================================
        $boissons = [
            [
                'nom'               => 'Eau minérale 1.5L',
                'code_barre'        => 'EAU-15-001',
                'prix_achat'        => 500,
                'prix_vente_detail' => 800,
                'prix_vente_gros'   => 700,
                'seuil_gros'        => 12,
                'seuil_alerte'      => 24,
                'unite_id'          => $uniteBouteille->id,
                'quantite_initiale' => 120,
                'image_url'         => 'https://images.unsplash.com/photo-1548839140-29a749e1cf4d?w=400&h=400&fit=crop',
            ],
            [
                'nom'               => 'Eau minérale 0.5L',
                'code_barre'        => 'EAU-05-001',
                'prix_achat'        => 250,
                'prix_vente_detail' => 400,
                'prix_vente_gros'   => 350,
                'seuil_gros'        => 24,
                'seuil_alerte'      => 30,
                'unite_id'          => $uniteBouteille->id,
                'quantite_initiale' => 200,
                'image_url'         => 'https://images.unsplash.com/photo-1616118132534-381148898bb4?w=400&h=400&fit=crop',
            ],
            [
                'nom'               => 'Boisson gazeuse Cola 1.5L',
                'code_barre'        => 'COLA-15-001',
                'prix_achat'        => 900,
                'prix_vente_detail' => 1500,
                'prix_vente_gros'   => 1200,
                'seuil_gros'        => 6,
                'seuil_alerte'      => 12,
                'unite_id'          => $uniteBouteille->id,
                'quantite_initiale' => 80,
                'image_url'         => 'https://images.unsplash.com/photo-1554866585-cd94860890b7?w=400&h=400&fit=crop',
            ],
            [
                'nom'               => 'Boisson gazeuse Orange 1.5L',
                'code_barre'        => 'ORNG-15-001',
                'prix_achat'        => 900,
                'prix_vente_detail' => 1500,
                'prix_vente_gros'   => 1200,
                'seuil_gros'        => 6,
                'seuil_alerte'      => 12,
                'unite_id'          => $uniteBouteille->id,
                'quantite_initiale' => 70,
                'image_url'         => 'https://images.unsplash.com/photo-1621506289937-a8e4df240d0b?w=400&h=400&fit=crop',
            ],
            [
                'nom'               => 'Jus d\'orange 1L',
                'code_barre'        => 'JUS-OR-001',
                'prix_achat'        => 1200,
                'prix_vente_detail' => 1800,
                'prix_vente_gros'   => 1500,
                'seuil_gros'        => 6,
                'seuil_alerte'      => 12,
                'unite_id'          => $uniteBouteille->id,
                'quantite_initiale' => 40,
                'image_url'         => 'https://images.unsplash.com/photo-1600271886742-f049cd451bba?w=400&h=400&fit=crop',
            ],
            [
                'nom'               => 'Jus de mangue 1L',
                'code_barre'        => 'JUS-MG-001',
                'prix_achat'        => 1300,
                'prix_vente_detail' => 1900,
                'prix_vente_gros'   => 1600,
                'seuil_gros'        => 6,
                'seuil_alerte'      => 12,
                'unite_id'          => $uniteBouteille->id,
                'quantite_initiale' => 35,
                'image_url'         => 'https://images.unsplash.com/photo-1546173159-315724a31696?w=400&h=400&fit=crop',
            ],
            [
                'nom'               => 'Pack 6 eaux 1.5L',
                'code_barre'        => 'EAU-PK6-001',
                'prix_achat'        => 2500,
                'prix_vente_detail' => 4000,
                'prix_vente_gros'   => 3500,
                'seuil_gros'        => 5,
                'seuil_alerte'      => 10,
                'unite_id'          => $unitePack->id,
                'quantite_initiale' => 30,
                'image_url'         => 'https://images.unsplash.com/photo-1560023907-5f339617ea30?w=400&h=400&fit=crop',
            ],
            [
                'nom'               => 'Carton 24 eaux 0.5L',
                'code_barre'        => 'EAU-CT24-001',
                'prix_achat'        => 5000,
                'prix_vente_detail' => 8000,
                'prix_vente_gros'   => 7000,
                'seuil_gros'        => 3,
                'seuil_alerte'      => 5,
                'unite_id'          => $uniteCarton->id,
                'quantite_initiale' => 15,
                'image_url'         => 'https://images.unsplash.com/photo-1523362628745-0c100150b504?w=400&h=400&fit=crop',
            ],
            [
                'nom'               => 'Thé glacé pêche 33cl',
                'code_barre'        => 'THE-PC-001',
                'prix_achat'        => 400,
                'prix_vente_detail' => 700,
                'prix_vente_gros'   => 600,
                'seuil_gros'        => 24,
                'seuil_alerte'      => 30,
                'unite_id'          => $uniteBouteille->id,
                'quantite_initiale' => 150,
                'image_url'         => 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?w=400&h=400&fit=crop',
            ],
            [
                'nom'               => 'Boisson énergisante 25cl',
                'code_barre'        => 'ENER-25-001',
                'prix_achat'        => 800,
                'prix_vente_detail' => 1500,
                'prix_vente_gros'   => 1200,
                'seuil_gros'        => 12,
                'seuil_alerte'      => 24,
                'unite_id'          => $uniteBouteille->id,
                'quantite_initiale' => 60,
                'image_url'         => 'https://images.unsplash.com/photo-1622543925917-763c34d1a86e?w=400&h=400&fit=crop',
            ],
        ];

        // ============================================================
        // CRÉATION
        // ============================================================
        foreach ($boissons as $data) {
            $quantiteInitiale = $data['quantite_initiale'];
            $imageUrl = $data['image_url'];
            unset($data['quantite_initiale'], $data['image_url']);

            // Télécharger l'image (optionnel, seulement si connexion internet)
            $imagePath = $this->telechargerImage($imageUrl, $data['code_barre']);

            $produit = Produit::create([
                'uuid'              => (string) Str::uuid(),
                'nom'               => $data['nom'],
                'code_barre'        => $data['code_barre'],
                'categorie_id'      => $catBoissons->id,
                'unite_id'          => $data['unite_id'],
                'image_path'        => $imagePath,
                'prix_achat'        => $data['prix_achat'],
                'prix_vente_detail' => $data['prix_vente_detail'],
                'prix_vente_gros'   => $data['prix_vente_gros'],
                'seuil_gros'        => $data['seuil_gros'],
                'seuil_alerte'      => $data['seuil_alerte'],
                'actif'             => true,
                'is_synced'         => true,
            ]);

            // Stock initial
            Stock::create([
                'produit_id' => $produit->id,
                'quantite'   => $quantiteInitiale,
            ]);
        }

        $this->command->info('✅ ' . count($boissons) . ' boissons créées avec images.');
    }

    /**
     * Télécharge une image depuis une URL et la stocke dans storage/app/public/produits/
     * Retourne le chemin relatif (ex: 'produits/EAU-15-001.jpg') ou null si échec.
     */
    private function telechargerImage(string $url, string $codeBarre): ?string
    {
        try {
            $contenu = @file_get_contents($url);
            if ($contenu === false) {
                $this->command->warn("⚠️  Image non téléchargée pour {$codeBarre}");
                return null;
            }

            $chemin = 'produits/' . Str::slug($codeBarre) . '.jpg';
            Storage::disk('public')->put($chemin, $contenu);

            return $chemin;
        } catch (\Throwable $e) {
            $this->command->warn("⚠️  Erreur image {$codeBarre} : {$e->getMessage()}");
            return null;
        }
    }
}
