<?php

namespace App\Services;

use App\Exceptions\VenteException;
use App\Models\CommandeFournisseur;
use App\Models\CommandeFournisseurLigne;
use App\Models\Fournisseur;
use App\Models\Produit;
use App\Models\Reception;
use App\Models\ReceptionLigne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CommandeFournisseurService
{
  public function __construct(
    private StockService $stockService,
    private PrixAchatService $prixAchatService
  ) {}

  /**
   * Crée une commande fournisseur (statut brouillon).
   *
   * @param array $lignes  [['produit_id' => 1, 'quantite' => 10, 'prix_unitaire' => 5000], ...]
   */
  public function creer(
    Fournisseur $fournisseur,
    array $lignes,
    ?string $dateCommande = null,
    ?string $dateLivraisonPrevue = null,
    ?string $note = null,
    ?int $userId = null
  ): CommandeFournisseur {
    if (empty($lignes)) {
      throw new VenteException('La commande doit contenir au moins une ligne.');
    }

    return DB::transaction(function () use (
      $fournisseur,
      $lignes,
      $dateCommande,
      $dateLivraisonPrevue,
      $note,
      $userId
    ) {
      $commande = CommandeFournisseur::create([
        'fournisseur_id'         => $fournisseur->id,
        'user_id'                => $userId ?? auth()->id(),
        'statut'                 => 'brouillon',
        'date_commande'          => $dateCommande ?? now()->toDateString(),
        'date_livraison_prevue'  => $dateLivraisonPrevue,
        'total'                  => 0,
        'montant_paye'           => 0,
        'reste_a_payer'          => 0,
        'note'                   => $note,
        'is_synced'              => true,
      ]);

      $total = 0;
      foreach ($lignes as $ligne) {
        $produit = Produit::findOrFail($ligne['produit_id']);
        $quantite = (int) $ligne['quantite'];
        $prix = (float) ($ligne['prix_unitaire'] ?? $produit->prix_achat);
        $sousTotal = $quantite * $prix;

        CommandeFournisseurLigne::create([
          'commande_fournisseur_id' => $commande->id,
          'produit_id'              => $produit->id,
          'quantite_commandee'      => $quantite,
          'quantite_recue'          => 0,
          'prix_unitaire'           => $prix,
          'sous_total'              => $sousTotal,
        ]);

        $total += $sousTotal;
      }

      $commande->update([
        'total'         => $total,
        'reste_a_payer' => $total,
      ]);

      return $commande->fresh(['lignes.produit', 'fournisseur']);
    });
  }

  /**
   * Marque une commande comme passée (brouillon → commandee).
   */
  public function valider(CommandeFournisseur $commande): CommandeFournisseur
  {
    if ($commande->statut !== 'brouillon') {
      throw new VenteException('Seule une commande en brouillon peut être validée.');
    }

    $commande->update(['statut' => 'commandee']);
    return $commande->fresh();
  }

  /**
   * Réceptionne une commande (totale ou partielle).
   *
   * @param array $receptions  [['ligne_id' => 1, 'quantite' => 5], ...]
   *                            Si vide → réception totale de toutes les lignes.
   */
  // public function receptionner(
  //     CommandeFournisseur $commande,
  //     array $receptions = [],
  //     ?string $dateReception = null
  // ): CommandeFournisseur {
  //     if (in_array($commande->statut, ['annulee', 'recue'])) {
  //         throw new VenteException('Cette commande ne peut plus être réceptionnée.');
  //     }

  //     if ($commande->statut === 'brouillon') {
  //         throw new VenteException('Validez la commande avant de la réceptionner.');
  //     }

  //     return DB::transaction(function () use ($commande, $receptions, $dateReception) {
  //         $commande->load('lignes.produit');

  //         // Si aucune réception fournie → tout recevoir
  //         if (empty($receptions)) {
  //             $receptions = $commande->lignes
  //                 ->map(fn ($l) => [
  //                     'ligne_id' => $l->id,
  //                     'quantite' => $l->quantite_restante,
  //                 ])
  //                 ->filter(fn ($r) => $r['quantite'] > 0)
  //                 ->values()
  //                 ->all();
  //         }

  //         foreach ($receptions as $reception) {
  //             $ligne = $commande->lignes->firstWhere('id', $reception['ligne_id']);
  //             if (! $ligne) {
  //                 throw new VenteException("Ligne #{$reception['ligne_id']} introuvable.");
  //             }

  //             $quantite = (int) $reception['quantite'];
  //             if ($quantite <= 0) {
  //                 continue;
  //             }
  //             if ($quantite > $ligne->quantite_restante) {
  //                 throw new VenteException(
  //                     "Quantité reçue ({$quantite}) supérieure au reste ({$ligne->quantite_restante}) pour « {$ligne->produit->nom} »."
  //                 );
  //             }

  //             // Mettre à jour la ligne
  //             $ligne->update([
  //                 'quantite_recue' => $ligne->quantite_recue + $quantite,
  //             ]);

  //             // Entrée en stock via StockService
  //             $this->stockService->enregistrerMouvement(
  //                 $ligne->produit,
  //                 'entree',
  //                 $quantite,
  //                 $commande->numero_commande,
  //                 null,
  //                 "Réception commande fournisseur {$commande->numero_commande}",
  //                 auth()->id(),
  //                 $commande->id   // commande_fournisseur_id
  //             );
  //         }

  //         // Déterminer le nouveau statut
  //         $commande->refresh()->load('lignes');
  //         $toutesRecues = $commande->lignes->every(fn ($l) => $l->est_recue);
  //         $aucuneRecue = $commande->lignes->every(fn ($l) => $l->quantite_recue === 0);

  //         $nouveauStatut = match (true) {
  //             $toutesRecues  => 'recue',
  //             $aucuneRecue   => 'commandee',
  //             default        => 'recue_partielle',
  //         };

  //         $commande->update([
  //             'statut'                => $nouveauStatut,
  //             'date_livraison_reelle' => $nouveauStatut === 'recue'
  //                 ? ($dateReception ?? now()->toDateString())
  //                 : $commande->date_livraison_reelle,
  //         ]);

  //         return $commande->fresh(['lignes.produit', 'fournisseur']);
  //     });
  // }

  // public function receptionner(
  //   CommandeFournisseur $commande,
  //   array $receptions = [],
  //   ?string $dateReception = null,
  //   bool $mettreAJourPrix = false
  // ): CommandeFournisseur {
  //   if (in_array($commande->statut, ['annulee', 'recue'])) {
  //     throw new VenteException('Cette commande ne peut plus être réceptionnée.');
  //   }

  //   if ($commande->statut === 'brouillon') {
  //     throw new VenteException('Validez la commande avant de la réceptionner.');
  //   }

  //   return DB::transaction(function () use ($commande, $receptions, $dateReception, $mettreAJourPrix) {
  //     $commande->load('lignes.produit');

  //     if (empty($receptions)) {
  //       $receptions = $commande->lignes
  //         ->map(fn($l) => [
  //           'ligne_id'           => $l->id,
  //           'quantite'           => $l->quantite_restante,
  //           'prix_unitaire_reel' => $l->prix_unitaire,
  //           'note_ecart'         => null,
  //         ])
  //         ->filter(fn($r) => $r['quantite'] > 0)
  //         ->values()
  //         ->all();
  //     }

  //     foreach ($receptions as $reception) {
  //       $ligne = $commande->lignes->firstWhere('id', $reception['ligne_id']);
  //       if (! $ligne) {
  //         throw new VenteException("Ligne #{$reception['ligne_id']} introuvable.");
  //       }

  //       $quantite = (int) $reception['quantite'];
  //       if ($quantite <= 0) continue;

  //       if ($quantite > $ligne->quantite_restante) {
  //         throw new VenteException(
  //           "Quantité reçue ({$quantite}) supérieure au reste ({$ligne->quantite_restante}) pour « {$ligne->produit->nom} »."
  //         );
  //       }

  //       $prixCommande = (float) $ligne->prix_unitaire;
  //       $prixReel = isset($reception['prix_unitaire_reel']) && $reception['prix_unitaire_reel'] !== null
  //         ? (float) $reception['prix_unitaire_reel']
  //         : $prixCommande;

  //       $ecartUnitaire = $prixReel - $prixCommande;
  //       $ecartTotal    = $ecartUnitaire * $quantite;
  //       $sousTotal     = $prixReel * $quantite;

  //       // Mise à jour de la ligne (unique source de vérité)
  //       $ligne->update([
  //         'quantite_recue'     => $ligne->quantite_recue + $quantite,
  //         'prix_unitaire_reel' => $prixReel,
  //         'ecart_prix'         => ($ligne->ecart_prix ?? 0) + $ecartTotal,
  //         'sous_total_reel'    => ($ligne->sous_total_reel ?? 0) + $sousTotal,
  //         'note_ecart'         => $reception['note_ecart'] ?? $ligne->note_ecart,
  //       ]);

  //       // Entrée en stock
  //       $this->stockService->enregistrerMouvement(
  //         $ligne->produit,
  //         'entree',
  //         $quantite,
  //         $commande->numero_commande,
  //         null,
  //         "Réception commande fournisseur {$commande->numero_commande}",
  //         auth()->id(),
  //         $commande->id
  //       );

  //       // Mise à jour du prix d'achat du produit si demandé
  //       if ($mettreAJourPrix) {
  //         $this->prixAchatService->mettreAJour(
  //           $ligne->produit,
  //           $prixReel,
  //           'reception_commande',
  //           $commande->id,
  //           null,
  //           "Réception {$commande->numero_commande}",
  //           true,
  //           $quantite
  //         );
  //       }
  //     }

  //     $commande->refresh()->load('lignes');
  //     $toutesRecues = $commande->lignes->every(fn($l) => $l->est_recue);
  //     $aucuneRecue  = $commande->lignes->every(fn($l) => $l->quantite_recue === 0);

  //     $nouveauStatut = match (true) {
  //       $toutesRecues => 'recue',
  //       $aucuneRecue  => 'commandee',
  //       default       => 'recue_partielle',
  //     };

  //     $commande->update([
  //       'statut'                => $nouveauStatut,
  //       'date_livraison_reelle' => $nouveauStatut === 'recue'
  //         ? ($dateReception ?? now()->toDateString())
  //         : $commande->date_livraison_reelle,
  //     ]);

  //     return $commande->fresh(['lignes.produit', 'fournisseur']);
  //   });
  // }

  //   public function receptionner(
  //     CommandeFournisseur $commande,
  //     array $receptions = [],
  //     ?string $dateReception = null,
  //     bool $mettreAJourPrix = false
  // ): CommandeFournisseur {
  //     // 🛡️ Vérifications de statut
  //     if (in_array($commande->statut, ['annulee', 'recue', 'cloturee'])) {
  //         throw new VenteException('Cette commande ne peut plus être réceptionnée.');
  //     }

  //     if ($commande->statut === 'brouillon') {
  //         throw new VenteException('Validez la commande avant de la réceptionner.');
  //     }

  //     return DB::transaction(function () use ($commande, $receptions, $dateReception, $mettreAJourPrix) {
  //         $commande->load('lignes.produit');

  //         // Pré-remplissage si aucune réception fournie (réception complète)
  //         if (empty($receptions)) {
  //             $receptions = $commande->lignes
  //                 ->map(fn ($l) => [
  //                     'ligne_id'           => $l->id,
  //                     'quantite'           => $l->quantite_restante,
  //                     'prix_unitaire_reel' => $l->prix_unitaire,
  //                     'note_ecart'         => null,
  //                 ])
  //                 ->filter(fn ($r) => $r['quantite'] > 0)
  //                 ->values()
  //                 ->all();
  //         }

  //         // 🔒 Filtrer les lignes à quantité > 0
  //         $lignesARecevoir = collect($receptions)
  //             ->filter(fn ($r) => (int) ($r['quantite'] ?? 0) > 0)
  //             ->values();

  //         if ($lignesARecevoir->isEmpty()) {
  //             throw new VenteException('Aucune quantité à réceptionner.');
  //         }

  //         // 🆕 1. Créer l'en-tête de réception
  //         $reception = Reception::create([
  //             'commande_fournisseur_id' => $commande->id,
  //             'date_reception'          => $dateReception ?? now()->toDateString(),
  //             'user_id'                 => auth()->id(),
  //             'statut'                  => 'validee',
  //         ]);

  //         // 🆕 2. Traiter chaque ligne
  //         foreach ($lignesARecevoir as $payload) {
  //             $ligne = $commande->lignes->firstWhere('id', $payload['ligne_id']);
  //             if (!$ligne) {
  //                 throw new VenteException("Ligne #{$payload['ligne_id']} introuvable.");
  //             }

  //             $quantite = (int) $payload['quantite'];

  //             // 🛡️ Plafond
  //             if ($quantite > $ligne->quantite_restante) {
  //                 throw new VenteException(
  //                     "Quantité reçue ({$quantite}) supérieure au reste ({$ligne->quantite_restante}) pour « {$ligne->produit->nom} »."
  //                 );
  //             }

  //             $prixCommande  = (float) $ligne->prix_unitaire;
  //             $prixReel      = isset($payload['prix_unitaire_reel']) && $payload['prix_unitaire_reel'] !== null
  //                 ? (float) $payload['prix_unitaire_reel']
  //                 : $prixCommande;

  //             $ecartUnitaire = $prixReel - $prixCommande;
  //             $ecartTotal    = $ecartUnitaire * $quantite;
  //             $sousTotal     = $prixReel * $quantite;

  //             // 🆕 3. Créer la ligne de réception (snapshot avant modification)
  //             ReceptionLigne::create([
  //                 'reception_id'                  => $reception->id,
  //                 'commande_fournisseur_ligne_id' => $ligne->id,
  //                 'quantite_recue'                => $quantite,
  //                 'quantite_restante_avant'       => $ligne->quantite_restante,
  //                 'prix_unitaire_reel'            => $prixReel,
  //                 'ecart_prix'                    => $ecartTotal,
  //                 'sous_total'                    => $sousTotal,
  //                 'note_ecart'                    => $payload['note_ecart'] ?? null,
  //             ]);

  //             // Mise à jour de la ligne de commande
  //             $ligne->update([
  //                 'quantite_recue'     => $ligne->quantite_recue + $quantite,
  //                 'prix_unitaire_reel' => $prixReel,
  //                 'ecart_prix'         => ($ligne->ecart_prix ?? 0) + $ecartTotal,
  //                 'sous_total_reel'    => ($ligne->sous_total_reel ?? 0) + $sousTotal,
  //                 'note_ecart'         => $payload['note_ecart'] ?? $ligne->note_ecart,
  //             ]);

  //             // Entrée en stock
  //             $this->stockService->enregistrerMouvement(
  //                 $ligne->produit,
  //                 'entree',
  //                 $quantite,
  //                 $commande->numero_commande,
  //                 null,
  //                 "Réception commande fournisseur {$commande->numero_commande}",
  //                 auth()->id(),
  //                 $commande->id
  //             );

  //             // Mise à jour du prix d'achat si demandé
  //             if ($mettreAJourPrix) {
  //                 $this->prixAchatService->mettreAJour(
  //                     $ligne->produit,
  //                     $prixReel,
  //                     'reception_commande',
  //                     $commande->id,
  //                     null,
  //                     "Réception {$commande->numero_commande}",
  //                     true,
  //                     $quantite
  //                 );
  //             }
  //         }

  //         // 🔄 Recalcul du statut de la commande
  //         $commande->refresh()->load('lignes');
  //         $toutesRecues = $commande->lignes->every(fn ($l) => $l->est_recue);
  //         $aucuneRecue  = $commande->lignes->every(fn ($l) => $l->quantite_recue === 0);

  //         $nouveauStatut = match (true) {
  //             $toutesRecues => 'recue',
  //             $aucuneRecue  => 'commandee',
  //             default       => 'recue_partielle',
  //         };

  //         $commande->update([
  //             'statut'                => $nouveauStatut,
  //             'date_livraison_reelle' => $nouveauStatut === 'recue'
  //                 ? ($dateReception ?? now()->toDateString())
  //                 : $commande->date_livraison_reelle,
  //         ]);

  //         return $commande->fresh(['lignes.produit', 'fournisseur']);
  //     });
  // }

  public function receptionner(
    CommandeFournisseur $commande,
    array $receptions = [],
    ?string $dateReception = null,
    bool $mettreAJourPrix = false,
    ?int $userId = null
  ): CommandeFournisseur {
    // 🛡️ Vérifications de statut
    if (in_array($commande->statut, ['annulee', 'recue'])) {
      throw new VenteException('Cette commande ne peut plus être réceptionnée.');
    }

    if ($commande->statut === 'brouillon') {
      throw new VenteException('Validez la commande avant de la réceptionner.');
    }

    $userId = $userId ?? auth()->id();
    $dateRec = $dateReception ?? now()->toDateString();

    return DB::transaction(function () use ($commande, $receptions, $dateRec, $mettreAJourPrix, $userId) {
      $commande->load('lignes.produit');

      // Pré-remplissage si aucune réception fournie (réception complète)
      if (empty($receptions)) {
        $receptions = $commande->lignes
          ->map(fn($l) => [
            'ligne_id'           => $l->id,
            'quantite'           => $l->quantite_restante,
            'prix_unitaire_reel' => $l->prix_unitaire,
            'note_ecart'         => null,
          ])
          ->filter(fn($r) => $r['quantite'] > 0)
          ->values()
          ->all();
      }

      // 🔒 Filtrer les lignes à quantité > 0
      $lignesARecevoir = collect($receptions)
        ->filter(fn($r) => (int) ($r['quantite'] ?? 0) > 0)
        ->values();

      if ($lignesARecevoir->isEmpty()) {
        throw new VenteException('Aucune quantité à réceptionner.');
      }

      // 🆕 1. Créer l'en-tête de réception
      $reception = Reception::create([
        'commande_fournisseur_id' => $commande->id,
        'date_reception'          => $dateRec,
        'user_id'                 => $userId,
        'statut'                  => 'validee',
      ]);

      // 🆕 2. Traiter chaque ligne
      foreach ($lignesARecevoir as $payload) {
        $ligne = $commande->lignes->firstWhere('id', $payload['ligne_id']);
        if (! $ligne) {
          throw new VenteException("Ligne #{$payload['ligne_id']} introuvable.");
        }

        $quantite = (int) $payload['quantite'];

        // 🛡️ Plafond
        if ($quantite > $ligne->quantite_restante) {
          throw new VenteException(
            "Quantité reçue ({$quantite}) supérieure au reste ({$ligne->quantite_restante}) pour « {$ligne->produit->nom} »."
          );
        }

        $prixCommande  = (float) $ligne->prix_unitaire;
        $prixReel      = isset($payload['prix_unitaire_reel']) && $payload['prix_unitaire_reel'] !== null
          ? (float) $payload['prix_unitaire_reel']
          : $prixCommande;

        $ecartUnitaire = $prixReel - $prixCommande;
        $ecartTotal    = $ecartUnitaire * $quantite;
        $sousTotal     = $prixReel * $quantite;

        // 🆕 3. Créer la ligne de réception (snapshot avant modification)
        ReceptionLigne::create([
          'reception_id'                  => $reception->id,
          'commande_fournisseur_ligne_id' => $ligne->id,
          'quantite_recue'                => $quantite,
          'quantite_restante_avant'       => $ligne->quantite_restante,
          'prix_unitaire_reel'            => $prixReel,
          'ecart_prix'                    => $ecartTotal,
          'sous_total'                    => $sousTotal,
          'note_ecart'                    => $payload['note_ecart'] ?? null,
        ]);

        // Mise à jour de la ligne de commande
        $ligne->update([
          'quantite_recue'     => $ligne->quantite_recue + $quantite,
          'prix_unitaire_reel' => $prixReel,
          'ecart_prix'         => ($ligne->ecart_prix ?? 0) + $ecartTotal,
          'sous_total_reel'    => ($ligne->sous_total_reel ?? 0) + $sousTotal,
          'note_ecart'         => $payload['note_ecart'] ?? $ligne->note_ecart,
        ]);

        // Entrée en stock
        $this->stockService->enregistrerMouvement(
          $ligne->produit,
          'entree',
          $quantite,
          $commande->numero_commande,
          null,
          "Réception commande fournisseur {$commande->numero_commande}",
          $userId,
          $commande->id
        );

        // Mise à jour du prix d'achat si demandé
        if ($mettreAJourPrix) {
          $this->prixAchatService->mettreAJour(
            $ligne->produit,
            $prixReel,
            'reception_commande',
            $commande->id,
            null,
            "Réception {$commande->numero_commande}",
            true,
            $quantite
          );
        }
      }

      // 🔄 Recalcul du statut de la commande
      $commande->refresh()->load('lignes');
      $toutesRecues = $commande->lignes->every(fn($l) => $l->est_recue);
      $aucuneRecue  = $commande->lignes->every(fn($l) => $l->quantite_recue === 0);

      $nouveauStatut = match (true) {
        $toutesRecues => 'recue',
        $aucuneRecue  => 'commandee',
        default       => 'recue_partielle',
      };

      $commande->update([
        'statut'                => $nouveauStatut,
        'date_livraison_reelle' => $nouveauStatut === 'recue'
          ? $dateRec
          : $commande->date_livraison_reelle,
      ]);

      return $commande->fresh(['lignes.produit', 'fournisseur']);
    });
  }


  /**
   * Annule une commande (si aucune réception).
   */
  public function annuler(CommandeFournisseur $commande, string $motif): CommandeFournisseur
  {
    if ($commande->quantite_totale_recue > 0) {
      throw new VenteException('Impossible d\'annuler : des produits ont déjà été reçus.');
    }

    $commande->update([
      'statut' => 'annulee',
      'note'   => trim(($commande->note ?? '') . "\n[Annulée] {$motif}"),
    ]);

    return $commande->fresh();
  }

  /**
   * Numéro de commande lisible : CF-20241209-0001
   */
  private function genererNumero(): string
  {
    $date = now()->format('Ymd');
    $compteur = CommandeFournisseur::whereDate('created_at', today())
      ->lockForUpdate()
      ->count() + 1;

    return sprintf('CF-%s-%04d', $date, $compteur);
  }
}
