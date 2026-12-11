<?php

namespace App\Services;

use App\Models\Client;
use App\Models\CreditTransaction;
use App\Exceptions\VenteException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreditService
{
    /**
     * Accorde un crédit à un client (il doit de l'argent).
     * Aucun argent n'est encaissé : pas de moyen de paiement.
     */
    public function accorderCredit(int $clientId, ?int $venteId, float $montant): CreditTransaction
    {
        return $this->enregistrer($clientId, $venteId, $montant, 'achat_credit');
    }

    /**
     * Enregistre un remboursement (le client paie sa dette).
     */
    public function enregistrerRemboursement(
        int $clientId,
        float $montant,
        int $moyenPaiementId,
        ?string $note = null
    ): CreditTransaction {
        if ($montant <= 0) {
            throw new VenteException('Le montant du remboursement doit être positif.');
        }

        return $this->enregistrer($clientId, null, -$montant, 'remboursement', $note, $moyenPaiementId);
    }

    /**
     * Ajustement manuel (correction d'erreur). Pas de moyen de paiement.
     */
    public function ajuster(int $clientId, float $montant, string $note): CreditTransaction
    {
        return $this->enregistrer($clientId, null, $montant, 'ajustement', $note);
    }

    /**
     * Logique commune : met à jour le solde live + crée la transaction.
     */
    private function enregistrer(
        int $clientId,
        ?int $venteId,
        float $montant,
        string $type,
        ?string $note = null,
        ?int $moyenPaiementId = null
    ): CreditTransaction {
        return DB::transaction(function () use ($clientId, $venteId, $montant, $type, $note, $moyenPaiementId) {
            $client = Client::lockForUpdate()->findOrFail($clientId);
            $client->update(['solde_actuel' => $client->solde_actuel + $montant]);

            return CreditTransaction::create([
                'uuid'              => (string) Str::uuid(),
                'client_id'         => $clientId,
                'vente_id'          => $venteId,
                'montant'           => $montant,
                'type'              => $type,
                'moyen_paiement_id' => $moyenPaiementId,
                'note'              => $note,
                'user_id'           => auth()->id(),
                'is_synced'         => true,
            ]);
        });
    }

    public function soldeDu(int $clientId): float
    {
        return (float) Client::findOrFail($clientId)->solde_actuel;
    }

    public function historique(int $clientId)
    {
        return CreditTransaction::with(['vente', 'moyenPaiement'])
            ->where('client_id', $clientId)
            ->latest()
            ->get();
    }
}
