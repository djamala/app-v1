<?php

namespace App\Services;

use App\Exceptions\VenteException;
use App\Models\Client;
use App\Models\CreditTransaction;
use App\Models\MoyenPaiement;
use App\Models\Vente;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreditService
{
    /* ==============================================================
       CRÉDIT / DETTE
       ============================================================== */

    /**
     * Accorde un crédit à un client (le client doit de l'argent).
     * Aucun encaissement : pas de moyen de paiement.
     */
    public function accorderCredit(
        int $clientId,
        ?int $venteId,
        float $montant,
        ?string $note = null
    ): CreditTransaction {
        if ($montant <= 0) {
            throw new VenteException('Le montant du crédit doit être positif.');
        }

        return $this->enregistrer(
            clientId:        $clientId,
            venteId:         $venteId,
            montant:         $montant,          // positif : dette augmente
            type:            'achat_credit',
            note:            $note,
            moyenPaiementId: null,
        );
    }

    /**
     * Enregistre un remboursement (le client paie sa dette).
     *
     * Met à jour :
     *  - le solde du client (diminue)
     *  - la vente liée (montant_paye, reste_a_payer, statut) si $vente fournie
     *  - crée une ligne CreditTransaction de type "remboursement"
     *
     * @param int         $clientId         Client qui rembourse
     * @param int         $moyenPaiementId  ID du moyen (espèces, mobile money…)
     * @param float       $montant          Montant remboursé (> 0)
     * @param Vente|null  $vente            Vente à solder (optionnel)
     * @param string|null $note             Note libre
     */
    public function enregistrerRemboursement(
        int $clientId,
        int $moyenPaiementId,
        float $montant,
        ?Vente $vente = null,
        ?string $note = null
    ): CreditTransaction {
        if ($montant <= 0) {
            throw new VenteException('Le montant du remboursement doit être positif.');
        }

        // Vérifie que le moyen existe (sinon ModelNotFoundException)
        MoyenPaiement::findOrFail($moyenPaiementId);

        // Vérifie que la vente (si fournie) appartient au client
        if ($vente !== null && (int) $vente->client_id !== $clientId) {
            throw new VenteException('La vente ne correspond pas au client.');
        }

        return DB::transaction(function () use ($clientId, $moyenPaiementId, $montant, $vente, $note) {
            // 1. Transaction de crédit (solde client mis à jour dans enregistrer())
            $transaction = $this->enregistrer(
                clientId:        $clientId,
                venteId:         $vente?->id,
                montant:         -$montant,               // négatif : dette diminue
                type:            'remboursement',
                note:            $note,
                moyenPaiementId: $moyenPaiementId,
            );

            // 2. Mise à jour de la vente liée (si fournie)
            if ($vente !== null) {
                $this->mettreAJourVente($vente, $montant);
            }

            return $transaction;
        });
    }

    /* ==============================================================
       AJUSTEMENT
       ============================================================== */

    /**
     * Ajustement manuel (correction d'erreur). Pas de moyen de paiement.
     * $montant peut être positif (dette augmente) ou négatif (dette diminue).
     */
    public function ajuster(
        int $clientId,
        float $montant,
        string $note
    ): CreditTransaction {
        if ($montant === 0.0) {
            throw new VenteException("Le montant de l'ajustement ne peut pas être nul.");
        }

        return $this->enregistrer(
            clientId:        $clientId,
            venteId:         null,
            montant:         $montant,
            type:            'ajustement',
            note:            $note,
            moyenPaiementId: null,
        );
    }

    /* ==============================================================
       MISE À JOUR DE LA VENTE (appelée dans enregistrerRemboursement)
       ============================================================== */

    /**
     * Met à jour la vente après remboursement :
     *  - montant_paye += montant
     *  - reste_a_payer = max(0, reste_a_payer - montant)
     *  - statut = 'soldee' si reste == 0, sinon 'partiel'
     */
    protected function mettreAJourVente(Vente $vente, float $montant): void
    {
        // Verrou pessimiste pour éviter les doubles remboursements concurrents
        $vente = Vente::lockForUpdate()->findOrFail($vente->id);

        $nouveauPaye  = (float) $vente->montant_paye + $montant;
        $nouveauReste = max(0.0, (float) $vente->total - $nouveauPaye);

        $vente->update([
            'montant_paye'  => $nouveauPaye,
            'reste_a_payer' => $nouveauReste,
            'statut'        => $nouveauReste <= 0.0 ? 'soldee' : 'partiel',
        ]);
    }

    /* ==============================================================
       LOGIQUE COMMUNE
       ============================================================== */

    /**
     * Logique commune : met à jour le solde live + crée la transaction.
     * Le solde est mis à jour dans la même transaction SQL que la création.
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

            $nouveauSolde = (float) $client->solde_actuel + $montant;

            $client->update(['solde_actuel' => $nouveauSolde]);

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
                'solde_apres'       => $nouveauSolde,   // 👈 utile pour audit
            ]);
        });
    }

    /* ==============================================================
       LECTURE
       ============================================================== */

    public function soldeDu(int $clientId): float
    {
        return (float) Client::findOrFail($clientId)->solde_actuel;
    }

    public function historique(int $clientId, ?string $type = null)
    {
        return CreditTransaction::with(['vente', 'moyenPaiement'])
            ->where('client_id', $clientId)
            ->when($type, fn ($q) => $q->where('type', $type))
            ->latest()
            ->get();
    }

    /**
     * Historique paginé (pour les écrans avec pagination).
     */
    public function historiquePagine(int $clientId, int $perPage = 25, ?string $type = null)
    {
        return CreditTransaction::with(['vente', 'moyenPaiement'])
            ->where('client_id', $clientId)
            ->when($type, fn ($q) => $q->where('type', $type))
            ->latest()
            ->paginate($perPage);
    }
}