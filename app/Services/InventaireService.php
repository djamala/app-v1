<?php

namespace App\Services;

use App\Models\Inventaire;
use App\Models\InventaireLigne;
use App\Models\Produit;
use App\Exceptions\VenteException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InventaireService
{
    public function __construct(
        private StockService $stockService
    ) {}

    /**
     * Crée un inventaire (brouillon) avec toutes les lignes produits.
     * Si $produitIds est null → tous les produits actifs.
     */
    public function creer(
        ?array $produitIds = null,
        ?string $dateInventaire = null,
        ?string $note = null,
        ?int $userId = null
    ): Inventaire {
        return DB::transaction(function () use (
            $produitIds, $dateInventaire, $note, $userId
        ) {
            $inventaire = Inventaire::create([
                'uuid'            => (string) Str::uuid(),
                'reference'       => $this->genererReference(),
                'statut'          => 'brouillon',
                'date_inventaire' => $dateInventaire ?? now()->toDateString(),
                'user_id'         => $userId ?? auth()->id(),
                'note'            => $note,
                'is_synced'       => true,
            ]);

            $query = Produit::with('stock')->actif();
            if ($produitIds) {
                $query->whereIn('id', $produitIds);
            }

            foreach ($query->get() as $produit) {
                InventaireLigne::create([
                    'inventaire_id'      => $inventaire->id,
                    'produit_id'         => $produit->id,
                    'quantite_theorique' => $produit->stock?->quantite ?? 0,
                    'quantite_physique'  => $produit->stock?->quantite ?? 0, // pré-rempli
                    'ecart'              => 0,
                    'prix_unitaire'      => $produit->prix_achat,
                    'valeur_ecart'       => 0,
                ]);
            }

            $this->recalculerTotaux($inventaire);

            return $inventaire->fresh('lignes.produit');
        });
    }

    /**
     * Démarre un inventaire (brouillon → en_cours).
     */
    public function demarrer(Inventaire $inventaire): Inventaire
    {
        if ($inventaire->statut !== 'brouillon') {
            throw new VenteException('Seul un inventaire en brouillon peut être démarré.');
        }

        $inventaire->update(['statut' => 'en_cours']);
        return $inventaire->fresh();
    }

    /**
     * Met à jour la quantité physique d'une ligne (et recalcule l'écart).
     */
    public function saisirLigne(
        Inventaire $inventaire,
        int $ligneId,
        int $quantitePhysique,
        ?string $note = null
    ): InventaireLigne {
        if (! in_array($inventaire->statut, ['brouillon', 'en_cours'])) {
            throw new VenteException('Cet inventaire n\'est plus modifiable.');
        }

        if ($quantitePhysique < 0) {
            throw new VenteException('La quantité physique ne peut pas être négative.');
        }

        return DB::transaction(function () use ($inventaire, $ligneId, $quantitePhysique, $note) {
            $ligne = $inventaire->lignes()->lockForUpdate()->findOrFail($ligneId);

            $ecart = $quantitePhysique - $ligne->quantite_theorique;
            $valeurEcart = $ecart * (float) $ligne->prix_unitaire;

            $ligne->update([
                'quantite_physique' => $quantitePhysique,
                'ecart'             => $ecart,
                'valeur_ecart'      => $valeurEcart,
                'note'              => $note ?? $ligne->note,
            ]);

            $this->recalculerTotaux($inventaire);

            return $ligne->fresh();
        });
    }

    /**
     * Valide l'inventaire : applique les ajustements de stock.
     */
    public function valider(Inventaire $inventaire, ?int $validePar = null): Inventaire
    {
        if (! in_array($inventaire->statut, ['brouillon', 'en_cours'])) {
            throw new VenteException('Cet inventaire ne peut plus être validé.');
        }

        return DB::transaction(function () use ($inventaire, $validePar) {
            $inventaire->load('lignes.produit.stock');

            foreach ($inventaire->lignes as $ligne) {
                if ($ligne->ecart === 0) {
                    continue;
                }

                // Ajuster le stock via StockService
                $this->stockService->ajuster(
                    $ligne->produit,
                    $ligne->quantite_physique,
                    "Inventaire {$inventaire->reference}" .
                        ($ligne->note ? " — {$ligne->note}" : ''),
                    $inventaire->id   // inventaire_id
                );
            }

            $inventaire->update([
                'statut'          => 'valide',
                'date_validation' => now(),
                'valide_par'      => $validePar ?? auth()->id(),
            ]);

            return $inventaire->fresh('lignes.produit');
        });
    }

    /**
     * Annule un inventaire (aucun ajustement appliqué).
     */
    public function annuler(Inventaire $inventaire, string $motif): Inventaire
    {
        if ($inventaire->statut === 'valide') {
            throw new VenteException('Un inventaire validé ne peut pas être annulé.');
        }

        $inventaire->update([
            'statut' => 'annule',
            'note'   => trim(($inventaire->note ?? '') . "\n[Annulé] {$motif}"),
        ]);

        return $inventaire->fresh();
    }

    /**
     * Recalcule les totaux de l'inventaire (nb produits, nb écarts, valeur).
     */
    private function recalculerTotaux(Inventaire $inventaire): void
    {
        $lignes = $inventaire->lignes()->get();

        $inventaire->update([
            'nb_produits'  => $lignes->count(),
            'nb_ecarts'    => $lignes->filter(fn ($l) => $l->ecart !== 0)->count(),
            'valeur_ecart' => $lignes->sum('valeur_ecart'),
        ]);
    }

    /**
     * Référence lisible : INV-20241209-0001
     */
    private function genererReference(): string
    {
        $date = now()->format('Ymd');
        $compteur = Inventaire::whereDate('created_at', today())
            ->lockForUpdate()
            ->count() + 1;

        return sprintf('INV-%s-%04d', $date, $compteur);
    }
}