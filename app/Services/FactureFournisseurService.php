<?php

namespace App\Services;

use App\Exceptions\VenteException;
use App\Models\FactureFournisseur;
use App\Models\PaiementFournisseur;
use App\Models\Reception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FactureFournisseurService
{
  /**
   * Crée une facture fournisseur + rattache les réceptions.
   */
  public function creer(array $data, array $receptionIds = []): FactureFournisseur
  {
    return DB::transaction(function () use ($data, $receptionIds) {
      $montantHt  = (float) $data['montant_ht'];
      $montantTva = (float) ($data['montant_tva'] ?? 0);
      $montantTtc = $montantHt + $montantTva;

      $facture = FactureFournisseur::create([
        'uuid'                    => (string) Str::uuid(),
        'numero_facture'          => $data['numero_facture'],
        'fournisseur_id'          => $data['fournisseur_id'],
        'commande_fournisseur_id' => $data['commande_fournisseur_id'] ?? null, // ← ajout
        'user_id'                 => auth()->id(),
        'date_facture'            => $data['date_facture'],
        'date_echeance'           => $data['date_echeance'] ?? null,
        'montant_ht'              => $montantHt,
        'montant_tva'             => $montantTva,
        'montant_ttc'             => $montantTtc,
        'fichier_path'            => $data['fichier_path'] ?? null,
        'note'                    => $data['note'] ?? null,
        'statut'                  => 'brouillon',
      ]);

      if (! empty($receptionIds)) {
        $this->rattacherReceptions($facture, $receptionIds);
      }

      return $facture->fresh(['receptions', 'paiements']);
    });
  }

  /**
   * Rattache des réceptions à une facture.
   */
  public function rattacherReceptions(FactureFournisseur $facture, array $receptionIds): void
  {
    DB::transaction(function () use ($facture, $receptionIds) {
      $receptions = Reception::whereIn('id', $receptionIds)
        ->whereHas(
          'commande',
          fn($q) =>
          $q->where('fournisseur_id', $facture->fournisseur_id)
        )
        ->get();

      if ($receptions->count() !== count($receptionIds)) {
        throw new VenteException(
          'Certaines réceptions n\'appartiennent pas au fournisseur de la facture.'
        );
      }

      // Éviter les doublons (déjà rattachées)
      $dejaRattachees = $facture->receptions()->pluck('receptions.id')->toArray();
      $aRattacher = $receptions->whereNotIn('id', $dejaRattachees);

      foreach ($aRattacher as $reception) {
        $montantReception = (float) $reception->montant_total;

        // Vérifier que le total affecté ne dépasse pas le TTC
        $dejaAffecte = (float) $facture->receptions()->sum('montant_affecte');
        if ($dejaAffecte + $montantReception > (float) $facture->montant_ttc + 0.01) {
          throw new VenteException(
            "Le montant affecté total dépasse le TTC de la facture."
          );
        }

        $facture->receptions()->attach($reception->id, [
          'montant_affecte' => $montantReception,
        ]);
      }

      // Passer en « validée » si au moins une réception est liée et statut brouillon
      if ($facture->statut === 'brouillon' && $facture->receptions()->exists()) {
        $facture->update(['statut' => 'validee']);
      }
    });
  }

  /**
   * Enregistre un paiement sur la facture.
   */
  public function enregistrerPaiement(FactureFournisseur $facture, array $data): PaiementFournisseur
  {
    if ($facture->statut === 'annulee') {
      throw new VenteException('Impossible de payer une facture annulée.');
    }

    $montant = (float) $data['montant'];

    if ($montant <= 0) {
      throw new VenteException('Le montant du paiement doit être positif.');
    }

    $reste = $facture->reste_a_payer;

    if ($montant > $reste + 0.01) {
      throw new VenteException(
        "Le montant ({$montant}) dépasse le reste à payer ({$reste})."
      );
    }

    return DB::transaction(function () use ($facture, $data, $montant) {
      $paiement = $facture->paiements()->create([
        'uuid'              => (string) Str::uuid(),
        'user_id'           => auth()->id(),
        'fournisseur_id'    => $facture->fournisseur_id,  // ← AJOUT
        'date_paiement'     => $data['date_paiement'],
        'montant'           => $montant,
        'moyen_paiement_id' => $data['moyen_paiement_id'],
        'reference'         => $data['reference'] ?? null,
        'justificatif_path' => $data['justificatif_path'] ?? null,
        'note'              => $data['note'] ?? null,
      ]);

      $this->recalculerStatut($facture);

      return $paiement;
    });
  }


  /**
   * Enregistre un paiement global à un fournisseur (sans facture précise).
   * Utile pour les acomptes ou avances.
   */
  public function enregistrerPaiementGlobal(int $fournisseurId, array $data): PaiementFournisseur
  {
    $montant = (float) $data['montant'];

    if ($montant <= 0) {
      throw new VenteException('Le montant du paiement doit être positif.');
    }

    return PaiementFournisseur::create([
      'uuid'                   => (string) Str::uuid(),
      'facture_fournisseur_id' => null,             // ← pas de facture
      'fournisseur_id'         => $fournisseurId,   // ← fournisseur direct
      'user_id'                => auth()->id(),
      'date_paiement'          => $data['date_paiement'],
      'montant'                => $montant,
      'moyen_paiement_id'      => $data['moyen_paiement_id'],
      'reference'              => $data['reference'] ?? null,
      'justificatif_path'      => $data['justificatif_path'] ?? null,
      'note'                   => $data['note'] ?? null,
    ]);
  }
  /**
   * Recalcule le statut de la facture selon les paiements.
   */
  public function recalculerStatut(FactureFournisseur $facture): void
  {
    if ($facture->statut === 'annulee') return;

    $paye = $facture->montant_paye;  // accesseur calculé
    $ttc  = (float) $facture->montant_ttc;

    $nouveauStatut = match (true) {
      $paye <= 0           => 'validee',
      $paye < $ttc - 0.01  => 'partiellement_payee',
      default              => 'payee',
    };

    $facture->update(['statut' => $nouveauStatut]);
  }

  /**
   * Annule une facture (uniquement si aucun paiement).
   */
  public function annuler(FactureFournisseur $facture, string $motif): void
  {
    if ($facture->montant_paye > 0) {
      throw new VenteException(
        'Impossible d\'annuler une facture ayant déjà reçu des paiements.'
      );
    }

    DB::transaction(function () use ($facture, $motif) {
      $facture->receptions()->detach();
      $facture->update([
        'statut' => 'annulee',
        'note'   => trim(($facture->note ?? '') . "\n[Annulée] " . $motif),
      ]);
    });
  }
}
