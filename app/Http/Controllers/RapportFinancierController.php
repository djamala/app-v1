<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\CommandeFournisseur;
use App\Models\MouvementStock;
use App\Models\Produit;
use App\Models\Vente;
use App\Models\VenteLigne;
use App\Services\ExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class RapportFinancierController extends Controller
{
  public function index(Request $request)
  {
    $request->validate([
      'date_debut' => 'nullable|date_format:Y-m-d',
      'date_fin'   => 'nullable|date_format:Y-m-d',
    ]);

    $dateDebut = $request->input('date_debut', now()->subDays(30)->toDateString());
    $dateFin   = $request->input('date_fin', now()->toDateString());

    if ($dateDebut > $dateFin) {
      [$dateDebut, $dateFin] = [$dateFin, $dateDebut];
    }

    $debut = Carbon::parse($dateDebut)->startOfDay();
    $fin   = Carbon::parse($dateFin)->endOfDay();

    // ============================================================
    // 1. COMPTE DE RÉSULTAT SIMPLIFIÉ
    // ============================================================

    // CA (ventes actives)
    $ca = (float) Vente::whereNull('annulee_at')
      ->whereBetween('created_at', [$debut, $fin])
      ->sum('total');

    // Coût d'achat des produits vendus (COGS)
    $cogs = (float) VenteLigne::query()
      ->join('ventes', 'vente_lignes.vente_id', '=', 'ventes.id')
      ->join('produits', 'vente_lignes.produit_id', '=', 'produits.id')
      ->whereNull('ventes.annulee_at')
      ->whereBetween('ventes.created_at', [$debut, $fin])
      ->sum(DB::raw('vente_lignes.quantite * produits.prix_achat'));

    // Marge brute
    $margeBrute = $ca - $cogs;
    $tauxMarge = $ca > 0 ? round(($margeBrute / $ca) * 100, 1) : 0;

    // Encaissements réels
    $encaissements = (float) Vente::whereNull('annulee_at')
      ->whereBetween('created_at', [$debut, $fin])
      ->sum('montant_paye');

    // Créances (reste dû sur ventes de la période)
    $creances = (float) Vente::whereNull('annulee_at')
      ->whereBetween('created_at', [$debut, $fin])
      ->sum('reste_a_payer');

    // ============================================================
    // 2. TRÉSORERIE
    // ============================================================

    // Encaissements clients
    $encaisseClients = $encaissements;

    // Paiements fournisseurs
    $payeFournisseurs = (float) \App\Models\PaiementFournisseur::whereBetween('date_paiement', [$debut, $fin])
      ->sum('montant');

    // Dettes fournisseurs actuelles
    $dettesFournisseurs = (float) CommandeFournisseur::whereNotIn('statut', ['annulee'])
      ->sum('reste_a_payer');

    // Créances clients actuelles
    $creancesClients = (float) Client::where('solde_actuel', '>', 0)->sum('solde_actuel');

    // Trésorerie nette (simplifiée)
    $tresorerieNette = $encaisseClients - $payeFournisseurs;

    // ============================================================
    // 3. VALEUR DU STOCK
    // ============================================================
    $valeurStock = Produit::query()
      ->join('stocks', 'produits.id', '=', 'stocks.produit_id')
      ->where('produits.actif', true)
      ->selectRaw('
                COALESCE(SUM(stocks.quantite * produits.prix_achat), 0) as valeur_achat,
                COALESCE(SUM(stocks.quantite * produits.prix_vente_detail), 0) as valeur_vente
            ')
      ->first();

    // ============================================================
    // 4. ÉVOLUTION MENSUELLE (6 derniers mois)
    // ============================================================
    $evolutionMensuelle = Vente::query()
      ->whereNull('annulee_at')
      ->where('created_at', '>=', now()->subMonths(6)->startOfMonth())
      ->selectRaw('
                DATE_FORMAT(created_at, "%Y-%m") as mois,
                COUNT(*) as nb_ventes,
                SUM(total) as ca,
                SUM(montant_paye) as encaisse
            ')
      ->groupBy('mois')
      ->orderBy('mois')
      ->get()
      ->map(fn($m) => [
        'mois'      => $m->mois,
        'nb_ventes' => (int) $m->nb_ventes,
        'ca'        => (float) $m->ca,
        'encaisse'  => (float) $m->encaisse,
      ]);

    // ============================================================
    // 5. RATIOS
    // ============================================================
    $ratios = [
      'taux_marge'          => $tauxMarge,
      'panier_moyen'        => $ca > 0
        ? round($ca / Vente::whereNull('annulee_at')->whereBetween('created_at', [$debut, $fin])->count(), 0)
        : 0,
      'taux_recouvrement'   => $ca > 0 ? round(($encaissements / $ca) * 100, 1) : 0,
      'rotation_stock'      => (float) $valeurStock->valeur_achat > 0
        ? round($cogs / (float) $valeurStock->valeur_achat, 2)
        : 0,
    ];

    return Inertia::render('rapports/Financier', [
      'compteResultat' => [
        'ca'           => $ca,
        'cogs'         => $cogs,
        'marge_brute'  => $margeBrute,
        'taux_marge'   => $tauxMarge,
        'encaissements' => $encaissements,
        'creances'     => $creances,
      ],
      'tresorerie' => [
        'encaisse_clients'    => $encaisseClients,
        'paye_fournisseurs'   => $payeFournisseurs,
        'tresorerie_nette'    => $tresorerieNette,
        'creances_clients'    => $creancesClients,
        'dettes_fournisseurs' => $dettesFournisseurs,
      ],
      'stock' => [
        'valeur_achat' => (float) $valeurStock->valeur_achat,
        'valeur_vente' => (float) $valeurStock->valeur_vente,
      ],
      'evolutionMensuelle' => $evolutionMensuelle,
      'ratios'             => $ratios,
      'filters'            => [
        'date_debut' => $dateDebut,
        'date_fin'   => $dateFin,
      ],
    ]);
  }


  public function export(Request $request, ExportService $export)
  {
    $request->validate([
      'date_debut' => 'nullable|date_format:Y-m-d',
      'date_fin'   => 'nullable|date_format:Y-m-d',
    ]);

    $dateDebut = $request->input('date_debut', now()->subDays(30)->toDateString());
    $dateFin   = $request->input('date_fin', now()->toDateString());

    // Récupérer les mêmes calculs que index()
    // (pour éviter la duplication, extrayez-les dans une méthode privée)
    $ca  = (float) \App\Models\Vente::whereNull('annulee_at')
      ->whereBetween('created_at', [\Carbon\Carbon::parse($dateDebut)->startOfDay(), \Carbon\Carbon::parse($dateFin)->endOfDay()])
      ->sum('total');
    $encaisse = (float) \App\Models\Vente::whereNull('annulee_at')
      ->whereBetween('created_at', [\Carbon\Carbon::parse($dateDebut)->startOfDay(), \Carbon\Carbon::parse($dateFin)->endOfDay()])
      ->sum('montant_paye');

    $entetes = ['Indicateur', 'Valeur'];
    $lignes = [
      ['Chiffre d\'affaires', $ca],
      ['Encaissements', $encaisse],
      ['Créances', $ca - $encaisse],
      ['Période', "{$dateDebut} → {$dateFin}"],
    ];

    $format = $request->input('format', 'xlsx');
    return $export->exporter("rapport-financier-{$dateDebut}_{$dateFin}", $entetes, $lignes, $format, [
      'titre' => 'Rapport financier',
    ]);
  }
}
