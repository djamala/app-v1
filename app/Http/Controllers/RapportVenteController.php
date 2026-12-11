<?php

namespace App\Http\Controllers;

use App\Models\Vente;
use App\Models\VenteLigne;
use App\Services\ExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class RapportVenteController extends Controller
{
  public function index(Request $request)
  {
    $request->validate([
      'date_debut' => 'nullable|date_format:Y-m-d',
      'date_fin'   => 'nullable|date_format:Y-m-d',
      'vendeur_id' => 'nullable|exists:users,id',
      'type_vente' => 'nullable|in:detail,gros',
    ]);

    // Période par défaut : 30 derniers jours
    $dateDebut = $request->input('date_debut', now()->subDays(30)->toDateString());
    $dateFin   = $request->input('date_fin', now()->toDateString());

    if ($dateDebut > $dateFin) {
      [$dateDebut, $dateFin] = [$dateFin, $dateDebut];
    }

    $debut = Carbon::parse($dateDebut)->startOfDay();
    $fin   = Carbon::parse($dateFin)->endOfDay();

    // ============================================================
    // REQUÊTE DE BASE (ventes actives sur la période)
    // ============================================================
    $baseQuery = Vente::query()
      ->whereNull('ventes.annulee_at')
      ->whereBetween('ventes.created_at', [$debut, $fin])
      ->when($request->filled('vendeur_id'), fn($q) => $q->where('user_id', $request->vendeur_id))
      ->when($request->filled('type_vente'), fn($q) => $q->where('type_vente', $request->type_vente));

    // ============================================================
    // 1. TOTAUX GÉNÉRAUX
    // ============================================================
    $totaux = (clone $baseQuery)
      ->selectRaw('
                COUNT(*) as nb_ventes,
                COALESCE(SUM(total), 0) as ca_total,
                COALESCE(SUM(montant_paye), 0) as total_encaisse,
                COALESCE(SUM(reste_a_payer), 0) as total_credit,
                COALESCE(AVG(total), 0) as panier_moyen
            ')
      ->first();

    // ============================================================
    // 2. ÉVOLUTION JOURNALIÈRE (courbe)
    // ============================================================
    $evolution = (clone $baseQuery)
      ->selectRaw('DATE(created_at) as jour, COUNT(*) as nb_ventes, SUM(total) as ca')
      ->groupBy('jour')
      ->orderBy('jour')
      ->get()
      ->map(fn($r) => [
        'jour'      => $r->jour,
        'nb_ventes' => (int) $r->nb_ventes,
        'ca'        => (float) $r->ca,
      ]);

    // ============================================================
    // 3. RÉPARTITION PAR TYPE (détail vs gros)
    // ============================================================
    $parType = (clone $baseQuery)
      ->selectRaw('type_vente, COUNT(*) as nb_ventes, SUM(total) as ca')
      ->groupBy('type_vente')
      ->get()
      ->map(fn($r) => [
        'type'      => $r->type_vente,
        'nb_ventes' => (int) $r->nb_ventes,
        'ca'        => (float) $r->ca,
      ]);

    // ============================================================
    // 4. RÉPARTITION PAR MODE DE PAIEMENT
    // ============================================================
    $parMode = (clone $baseQuery)
      ->selectRaw('mode_paiement, COUNT(*) as nb_ventes, SUM(total) as ca')
      ->groupBy('mode_paiement')
      ->get()
      ->map(fn($r) => [
        'mode'      => $r->mode_paiement,
        'nb_ventes' => (int) $r->nb_ventes,
        'ca'        => (float) $r->ca,
      ]);

    // ============================================================
    // 5. TOP 10 PRODUITS (par CA)
    // ============================================================
    $topProduits = VenteLigne::query()
      ->join('ventes', 'vente_lignes.vente_id', '=', 'ventes.id')
      ->join('produits', 'vente_lignes.produit_id', '=', 'produits.id')
      ->whereNull('ventes.annulee_at')
      ->whereBetween('ventes.created_at', [$debut, $fin])
      ->when($request->filled('vendeur_id'), fn($q) => $q->where('ventes.user_id', $request->vendeur_id))
      ->selectRaw('
                produits.id,
                produits.nom,
                SUM(vente_lignes.quantite) as quantite_vendue,
                SUM(vente_lignes.sous_total) as ca,
                SUM((vente_lignes.prix_unitaire - produits.prix_achat) * vente_lignes.quantite) as benefice
            ')
      ->groupBy('produits.id', 'produits.nom')
      ->orderByDesc('ca')
      ->limit(10)
      ->get()
      ->map(fn($r) => [
        'id'                => $r->id,
        'nom'               => $r->nom,
        'quantite_vendue'   => (int) $r->quantite_vendue,
        'ca'                => (float) $r->ca,
        'benefice'          => (float) $r->benefice,
      ]);

    // ============================================================
    // 6. PERFORMANCE PAR VENDEUR
    // ============================================================
    $parVendeur = (clone $baseQuery)
      ->join('users', 'ventes.user_id', '=', 'users.id')
      ->selectRaw('
                users.id,
                users.name,
                COUNT(ventes.id) as nb_ventes,
                SUM(ventes.total) as ca
            ')
      ->groupBy('users.id', 'users.name')
      ->orderByDesc('ca')
      ->get()
      ->map(fn($r) => [
        'id'        => $r->id,
        'nom'       => $r->name,
        'nb_ventes' => (int) $r->nb_ventes,
        'ca'        => (float) $r->ca,
      ]);

    return Inertia::render('rapports/Ventes', [
      'totaux'       => [
        'nb_ventes'       => (int) $totaux->nb_ventes,
        'ca_total'        => (float) $totaux->ca_total,
        'total_encaisse'  => (float) $totaux->total_encaisse,
        'total_credit'    => (float) $totaux->total_credit,
        'panier_moyen'    => (float) $totaux->panier_moyen,
      ],
      'evolution'    => $evolution,
      'parType'      => $parType,
      'parMode'      => $parMode,
      'topProduits'  => $topProduits,
      'parVendeur'   => $parVendeur,
      'vendeurs'     => \App\Models\User::orderBy('name')->get(['id', 'name']),
      'filters'      => [
        'date_debut' => $dateDebut,
        'date_fin'   => $dateFin,
        'vendeur_id' => $request->vendeur_id,
        'type_vente' => $request->type_vente,
      ],
    ]);
  }

  public function export(Request $request, ExportService $export)
  {
    $request->validate([
      'date_debut' => 'nullable|date_format:Y-m-d',
      'date_fin'   => 'nullable|date_format:Y-m-d',
      'format'     => 'nullable|in:csv,xlsx',
    ]);

    $dateDebut = $request->input('date_debut', now()->subDays(30)->toDateString());
    $dateFin   = $request->input('date_fin', now()->toDateString());

    $debut = \Carbon\Carbon::parse($dateDebut)->startOfDay();
    $fin   = \Carbon\Carbon::parse($dateFin)->endOfDay();

    // Récupérer les ventes de la période
    $ventes = \App\Models\Vente::query()
      ->with(['client:id,nom', 'user:id,name'])
      ->withSum('lignes as nombre_articles', 'quantite')
      ->whereNull('annulee_at')
      ->whereBetween('created_at', [$debut, $fin])
      ->orderBy('created_at')
      ->get();

    $entetes = [
      'N° Reçu',
      'Date',
      'Client',
      'Vendeur',
      'Type',
      'Articles',
      'Total',
      'Payé',
      'Reste',
      'Statut',
    ];

    $lignes = $ventes->map(fn($v) => [
      $v->numero_recu,
      $v->created_at->format('d/m/Y H:i'),
      $v->client?->nom ?? 'Client comptoir',
      $v->user?->name ?? '—',
      $v->type_vente === 'gros' ? 'Gros' : 'Détail',
      $v->nombre_articles ?? 0,
      (float) $v->total,
      (float) $v->montant_paye,
      (float) $v->reste_a_payer,
      $v->reste_a_payer > 0 ? 'À crédit' : 'Soldée',
    ])->toArray();

    $format = $request->input('format', 'xlsx');
    $nomFichier = "rapport-ventes-{$dateDebut}_{$dateFin}";

    return $export->exporter($nomFichier, $entetes, $lignes, $format, [
      'titre' => 'Rapport des ventes',
      'meta'  => [
        'Période'    => "{$dateDebut} → {$dateFin}",
        'Généré le'  => now()->format('d/m/Y H:i'),
        'Nb ventes'  => $ventes->count(),
      ],
    ]);
  }
}
