<?php

namespace App\Services;

use App\Models\Fournisseur;
use App\Models\PaiementFournisseur;
use App\Exceptions\VenteException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FournisseurService
{
    /**
     * Crée un fournisseur.
     */
    public function creer(array $data): Fournisseur
    {
        return Fournisseur::create([
            'uuid'      => (string) Str::uuid(),
            'nom'       => $data['nom'],
            'contact'   => $data['contact'] ?? null,
            'telephone' => $data['telephone'] ?? null,
            'email'     => $data['email'] ?? null,
            'adresse'   => $data['adresse'] ?? null,
            'note'      => $data['note'] ?? null,
            'actif'     => $data['actif'] ?? true,
            'is_synced' => true,
        ]);
    }

    /**
     * Met à jour un fournisseur.
     */
    public function mettreAJour(Fournisseur $fournisseur, array $data): Fournisseur
    {
        $fournisseur->update($data);
        return $fournisseur->fresh();
    }

    /**
     * Désactive un fournisseur (soft delete).
     */
    public function desactiver(Fournisseur $fournisseur): void
    {
        if ($fournisseur->commandes()->enCours()->exists()) {
            throw new VenteException(
                'Impossible de désactiver : des commandes sont en cours.'
            );
        }
        $fournisseur->update(['actif' => false]);
        $fournisseur->delete();
    }

    /**
     * Enregistre un paiement à un fournisseur (global ou lié à une commande).
     */
    public function enregistrerPaiement(
        Fournisseur $fournisseur,
        float $montant,
        ?int $commandeId = null,
        ?string $modePaiement = null,
        ?string $reference = null,
        ?string $note = null,
        ?string $datePaiement = null,
        ?int $userId = null
    ): PaiementFournisseur {
        if ($montant <= 0) {
            throw new VenteException('Le montant doit être positif.');
        }

        return DB::transaction(function () use (
            $fournisseur, $montant, $commandeId,
            $modePaiement, $reference, $note, $datePaiement, $userId
        ) {
            $paiement = PaiementFournisseur::create([
                'uuid'                    => (string) Str::uuid(),
                'commande_fournisseur_id' => $commandeId,
                'fournisseur_id'          => $fournisseur->id,
                'user_id'                 => $userId ?? auth()->id(),
                'montant'                 => $montant,
                'mode_paiement'           => $modePaiement,
                'reference'               => $reference,
                'note'                    => $note,
                'date_paiement'           => $datePaiement ?? now()->toDateString(),
                'is_synced'               => true,
            ]);

            // Si le paiement est lié à une commande, mettre à jour son solde
            if ($commandeId) {
                $commande = $fournisseur->commandes()->lockForUpdate()->findOrFail($commandeId);
                $commande->update([
                    'montant_paye'  => $commande->montant_paye + $montant,
                    'reste_a_payer' => max(0, $commande->reste_a_payer - $montant),
                ]);
            }

            return $paiement;
        });
    }

    /**
     * Solde dû au fournisseur (toutes commandes non soldées).
     */
    public function soldeDu(Fournisseur $fournisseur): float
    {
        return (float) $fournisseur->commandes()
            ->where('statut', '!=', 'annulee')
            ->sum('reste_a_payer');
    }
}