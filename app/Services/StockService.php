<?php

namespace App\Services;

use App\Models\Produit;
use App\Models\MouvementStock;
use App\Exceptions\StockInsuffisantException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StockService
{
    /**
     * Enregistre un mouvement de stock et met à jour le compteur.
     */
    public function enregistrerMouvement(
        Produit $produit,
        string $type,
        int $quantite,
        ?string $reference = null,
        ?int $venteId = null,
        ?string $motif = null,
        ?int $userId = null,
        ?int $commandeFournisseurId = null,   // ← AJOUT
        ?int $inventaireId = null             // ← AJOUT
    ): MouvementStock {
        if ($quantite <= 0) {
            throw new \InvalidArgumentException('La quantité doit être positive.');
        }

        return DB::transaction(function () use ($produit, $type, $quantite, $reference, $venteId, $motif, $userId, $commandeFournisseurId, $inventaireId) {
            // Verrou pessimiste pour éviter les conflits concurrents
            $stock = $produit->stock()
                ->lockForUpdate()
                ->firstOrCreate(
                    ['produit_id' => $produit->id],
                    ['quantite' => 0]
                );

            $avant = $stock->quantite;

            // Déterminer le sens du mouvement
            $entree = in_array($type, ['entree', 'retour', 'ajustement_positif']);
            $delta  = $entree ? $quantite : -$quantite;
            $apres  = $avant + $delta;

            // Refuser une sortie qui rendrait le stock négatif
            if ($apres < 0) {
                throw new StockInsuffisantException(
                    "Stock insuffisant pour « {$produit->nom} » : disponible {$avant}, demandé {$quantite}."
                );
            }

            $stock->update(['quantite' => $apres]);

            return MouvementStock::create([
                'uuid'           => (string) Str::uuid(),
                'produit_id'     => $produit->id,
                'type'           => $type,
                'quantite'       => $quantite,
                'quantite_avant' => $avant,
                'quantite_apres' => $apres,
                'reference'      => $reference,
                'vente_id'       => $venteId,
                'motif'          => $motif,
                'user_id'        => $userId ?? auth()->id(),
                'commande_fournisseur_id' => $commandeFournisseurId,
                'inventaire_id' => $inventaireId,
                'is_synced'      => true,
            ]);
        });
    }

    /**
     * Entrée de stock (réapprovisionnement fournisseur).
     */
    public function entree(Produit $produit, int $quantite, ?string $reference = null, ?string $motif = null): MouvementStock
    {
        return $this->enregistrerMouvement($produit, 'entree', $quantite, $reference, null, $motif);
    }

    /**
     * Sortie manuelle (perte, casse, don...).
     */
    public function sortie(Produit $produit, int $quantite, string $motif): MouvementStock
    {
        return $this->enregistrerMouvement($produit, 'sortie', $quantite, null, null, $motif);
    }

    /**
     * Ajustement après inventaire physique.
     */
    public function ajuster(Produit $produit, int $nouvelleQuantite, string $motif, ?int $inventaireId = null ): MouvementStock
    {
        $stock = $produit->stock()->firstOrCreate(
            ['produit_id' => $produit->id],
            ['quantite' => 0]
        );

        $difference = $nouvelleQuantite - $stock->quantite;

        if ($difference === 0) {
            throw new \InvalidArgumentException('Aucun écart à ajuster.');
        }

        return $this->enregistrerMouvement(
            $produit,
            $difference > 0 ? 'ajustement_positif' : 'ajustement',
            abs($difference),
            null,
            null,
            $motif,
            null,
            $inventaireId
        );
    }

    /**
     * Quantité disponible d'un produit.
     */
    public function disponible(Produit $produit): int
    {
        return $produit->stock?->quantite ?? 0;
    }

    /**
     * Produits sous le seuil d'alerte.
     */
    public function produitsEnAlerte()
    {
        return Produit::with('stock')
            ->where('actif', true)
            ->whereHas('stock', function ($q) {
                $q->whereColumn('stocks.quantite', '<=', 'produits.seuil_alerte');
            })
            ->get();
    }
}
