<?php

namespace App\Services;

use App\Models\Produit;
use App\Models\Vente;
use App\Models\VenteLigne;
use App\Exceptions\VenteException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class VenteService
{
    public function __construct(
        private StockService $stockService,
        private CreditService $creditService
    ) {}

    /**
     * @param array $lignes [['produit_id' => 1, 'quantite' => 5, 'type_prix' => 'auto'], ...]
     */
    public function enregistrer(
        array $lignes,
        ?int $moyenPaiementId = null,
        ?int $clientId = null,
        float $montantPaye = 0,
        ?string $note = null,
        ?int $userId = null
    ): Vente {
        if (empty($lignes)) {
            throw new VenteException('La vente doit contenir au moins une ligne.');
        }

        if ($montantPaye < 0) {
            throw new VenteException('Le montant payé ne peut pas être négatif.');
        }

        if ($montantPaye > 0 && !$moyenPaiementId) {
            throw new VenteException('Un moyen de paiement est requis quand un montant est encaissé.');
        }

        return DB::transaction(function () use ($lignes, $moyenPaiementId, $clientId, $montantPaye, $note, $userId) {
            $vente = Vente::create([
                'uuid'              => (string) Str::uuid(),
                'numero_recu'       => $this->genererNumeroRecu(),
                'client_id'         => $clientId,
                'type_vente'        => 'detail', // recalculé plus bas
                'total'             => 0,
                'montant_paye'      => $montantPaye,
                'reste_a_payer'     => 0,
                'moyen_paiement_id' => $montantPaye > 0 ? $moyenPaiementId : null,
                'note'              => $note,
                'user_id'           => $userId ?? auth()->id(),
                'is_synced'         => true,
            ]);

            $total = 0;
            $contientGros = false;

            foreach ($lignes as $ligne) {
                $produit = Produit::with('stock')->findOrFail($ligne['produit_id']);
                $quantite = (int) $ligne['quantite'];

                if ($quantite <= 0) {
                    throw new VenteException("Quantité invalide pour « {$produit->nom} ».");
                }

                $typePrix = $ligne['type_prix'] ?? 'auto';
                if ($typePrix === 'auto') {
                    $typePrix = ($produit->prix_vente_gros && $quantite >= $produit->seuil_gros)
                        ? 'gros'
                        : 'detail';
                }

                $prixUnitaire = $typePrix === 'gros'
                    ? $produit->prix_vente_gros
                    : $produit->prix_vente_detail;

                if ($prixUnitaire === null) {
                    throw new VenteException("Aucun prix défini pour « {$produit->nom} » en mode {$typePrix}.");
                }

                $sousTotal = $prixUnitaire * $quantite;

                VenteLigne::create([
                    'vente_id'      => $vente->id,
                    'produit_id'    => $produit->id,
                    'quantite'      => $quantite,
                    'type_prix'     => $typePrix,
                    'prix_unitaire' => $prixUnitaire,
                    'sous_total'    => $sousTotal,
                ]);

                // Décrémente le stock (exception si insuffisant)
                $this->stockService->enregistrerMouvement(
                    $produit,
                    'vente',
                    $quantite,
                    $vente->numero_recu,
                    $vente->id
                );

                $total += $sousTotal;
                if ($typePrix === 'gros') {
                    $contientGros = true;
                }
            }

            $reste = max(0, $total - $montantPaye);

            if ($reste > 0) {
                if (!$clientId) {
                    throw new VenteException('Un client est requis pour une vente à crédit.');
                }
                $this->creditService->accorderCredit($clientId, $vente->id, $reste);
            }

            $vente->update([
                'total'         => $total,
                'reste_a_payer' => $reste,
                'type_vente'    => $contientGros ? 'gros' : 'detail',
            ]);

            return $vente->fresh(['lignes', 'client', 'moyenPaiement']);
        });
    }

    private function genererNumeroRecu(): string
    {
        $date = now()->format('Ymd');
        $compteur = Vente::whereDate('created_at', today())->lockForUpdate()->count() + 1;

        return sprintf('V-%s-%04d', $date, $compteur);
    }

    public function annuler(Vente $vente, string $motif): Vente
    {
        if ($vente->est_annulee) {
            throw new VenteException('Cette vente est déjà annulée.');
        }

        return DB::transaction(function () use ($vente, $motif) {
            // 1. Restituer le stock
            foreach ($vente->lignes as $ligne) {
                $this->stockService->enregistrerMouvement(
                    $ligne->produit,
                    'retour',
                    $ligne->quantite,
                    $vente->numero_recu,
                    $vente->id,
                    "Annulation vente {$vente->numero_recu} : {$motif}"
                );
            }

            // 2. Annuler la dette client
            if ($vente->reste_a_payer > 0 && $vente->client_id) {
                $this->creditService->ajuster(
                    $vente->client_id,
                    -$vente->reste_a_payer,
                    "Annulation vente {$vente->numero_recu} : {$motif}"
                );
            }

            // 3. Marquer comme annulée
            $vente->update([
                'annulee_at'       => now(),
                'annulee_par'      => auth()->id(),
                'motif_annulation' => $motif,
            ]);

            return $vente->fresh();
        });
    }
}
