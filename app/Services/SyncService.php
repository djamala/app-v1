<?php

namespace App\Services;

use App\Models\Vente;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SyncService
{
    public function __construct(
        private VenteService $venteService,
        private CreditService $creditService
    ) {}

    /**
     * Synchronise un lot de ventes créées hors ligne.
     *
     * @param array $ventes  Tableau de ventes avec leurs lignes et uuid.
     * @return array  Rapport : créées, ignorées, erreurs.
     */
    public function synchroniserVentes(array $ventes): array
    {
        $rapport = ['creees' => 0, 'ignorees' => 0, 'erreurs' => []];

        foreach ($ventes as $data) {
            try {
                DB::transaction(function () use ($data, &$rapport) {
                    // Idempotence : si l'uuid existe déjà, on ignore
                    $existante = Vente::where('uuid', $data['uuid'])->first();
                    if ($existante) {
                        $rapport['ignorees']++;
                        return;
                    }

                    // Rejouer la vente via le service métier
                    $this->venteService->enregistrer(
                        $data['lignes'],
                        $data['mode_paiement'],
                        $data['client_id'] ?? null,
                        (float) ($data['montant_paye'] ?? 0),
                        $data['note'] ?? null,
                        $data['user_id'] ?? null
                    );

                    // Marquer la vente comme synchronisée
                    Vente::where('uuid', $data['uuid'])->update([
                        'uuid'      => $data['uuid'], // conservé pour traçabilité
                        'is_synced' => true,
                    ]);

                    $rapport['creees']++;
                });
            } catch (\Throwable $e) {
                Log::error("Sync vente {$data['uuid']} échouée", ['erreur' => $e->getMessage()]);
                $rapport['erreurs'][] = [
                    'uuid'    => $data['uuid'] ?? null,
                    'message' => $e->getMessage(),
                ];
            }
        }

        return $rapport;
    }

    /**
     * Synchronise les remboursements hors ligne.
     */
    public function synchroniserRemboursements(array $remboursements): array
    {
        $rapport = ['creees' => 0, 'ignorees' => 0, 'erreurs' => []];

        foreach ($remboursements as $data) {
            try {
                $existe = \App\Models\CreditTransaction::where('uuid', $data['uuid'])->exists();
                if ($existe) {
                    $rapport['ignorees']++;
                    continue;
                }

                $this->creditService->enregistrerRemboursement(
                    $data['client_id'],
                    (float) $data['montant'],
                    $data['note'] ?? null
                );

                $rapport['creees']++;
            } catch (\Throwable $e) {
                $rapport['erreurs'][] = [
                    'uuid'    => $data['uuid'] ?? null,
                    'message' => $e->getMessage(),
                ];
            }
        }

        return $rapport;
    }
}
