<?php

namespace App\Services;

use App\Models\HistoriquePrixProduit;
use App\Models\Produit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PrixAchatService
{
    /**
     * Met à jour le prix d'achat d'un produit et trace l'historique.
     *
     * @param string $source 'reception_commande', 'ajustement_manuel', 'inventaire'
     */
    public function mettreAJour(
        Produit $produit,
        float $nouveauPrix,
        string $source,
        ?int $commandeId = null,
        ?int $inventaireId = null,
        ?string $note = null,
        bool $recalculerCmp = true,
        ?int $quantiteRecue = null
    ): ?HistoriquePrixProduit {
        $ancienPrix = (float) $produit->prix_achat;

        if (abs($ancienPrix - $nouveauPrix) < 0.01) {
            return null; // pas de changement significatif
        }

        return DB::transaction(function () use (
            $produit, $ancienPrix, $nouveauPrix, $source,
            $commandeId, $inventaireId, $note, $recalculerCmp, $quantiteRecue
        ) {
            $variation = $nouveauPrix - $ancienPrix;
            $variationPct = $ancienPrix > 0
                ? round(($variation / $ancienPrix) * 100, 2)
                : 0;

            // Calcul du CMP si demandé
            $cmp = $produit->prix_achat_cmp ?? $ancienPrix;
            if ($recalculerCmp && $quantiteRecue) {
                $stockActuel = $produit->stock?->quantite ?? 0;
                $totalAvant = $stockActuel * (float) $cmp;
                $totalNouveau = $quantiteRecue * $nouveauPrix;
                $totalQuantite = $stockActuel + $quantiteRecue;

                $cmp = $totalQuantite > 0
                    ? round(($totalAvant + $totalNouveau) / $totalQuantite, 2)
                    : $nouveauPrix;
            }

            // Mettre à jour le produit
            $produit->update([
                'prix_achat'         => $nouveauPrix,
                'prix_achat_cmp'     => $cmp,
                'prix_achat_maj_at'  => now(),
            ]);

            // Créer l'historique
            return HistoriquePrixProduit::create([
                'uuid'                    => (string) Str::uuid(),
                'produit_id'              => $produit->id,
                'prix_achat_avant'        => $ancienPrix,
                'prix_achat_apres'        => $nouveauPrix,
                'variation'               => $variation,
                'variation_pct'           => $variationPct,
                'source'                  => $source,
                'commande_fournisseur_id' => $commandeId,
                'inventaire_id'           => $inventaireId,
                'note'                    => $note,
                'user_id'                 => auth()->id(),
            ]);
        });
    }

    /**
     * Ajustement manuel du prix d'achat.
     */
    public function ajusterManuellement(
        Produit $produit,
        float $nouveauPrix,
        ?string $note = null
    ): ?HistoriquePrixProduit {
        return $this->mettreAJour(
            $produit,
            $nouveauPrix,
            'ajustement_manuel',
            null,
            null,
            $note,
            false // pas de CMP pour un ajustement manuel
        );
    }
}