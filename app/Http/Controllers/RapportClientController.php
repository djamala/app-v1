<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\CreditTransaction;
use App\Models\Vente;
use App\Services\ExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class RapportClientController extends Controller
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
    // 1. TOTAUX GLOBAUX
    // ============================================================
    $totaux = [
      'nb_clients'         => Client::count(),
      'nb_clients_actifs'  => Vente::whereNull('annulee_at')
        ->whereBetween('created_at', [$debut, $fin])
        ->whereNotNull('client_id')
        ->distinct('client_id')
        ->count('client_id'),
      'total_dette'        => (float) Client::where('solde_actuel', '>', 0)->sum('solde_actuel'),
      'nb_debiteurs'       => Client::where('solde_actuel', '>', 0)->count(),
    ];

    // ============================================================
    // 2. TOP 10 CLIENTS PAR CA (sur la période)
    // ============================================================
    $topClients = Vente::query()
      ->join('clients', 'ventes.client_id', '=', 'clients.id')
      ->whereNull('ventes.annulee_at')
      ->whereBetween('ventes.created_at', [$debut, $fin])
      ->whereNotNull('ventes.client_id')
      ->selectRaw('
                clients.id,
                clients.nom,
                clients.telephone,
                clients.type_client,
                COUNT(ventes.id) as nb_ventes,
                SUM(ventes.total) as ca,
                SUM(ventes.reste_a_payer) as credit_restant
            ')
      ->groupBy('clients.id', 'clients.nom', 'clients.telephone', 'clients.type_client')
      ->orderByDesc('ca')
      ->limit(10)
      ->get()
      ->map(fn($c) => [
        'id'             => $c->id,
        'nom'            => $c->nom,
        'telephone'      => $c->telephone,
        'type_client'    => $c->type_client,
        'nb_ventes'      => (int) $c->nb_ventes,
        'ca'             => (float) $c->ca,
        'credit_restant' => (float) $c->credit_restant,
      ]);

    // ============================================================
    // 3. RÉPARTITION PAR TYPE (détail vs gros)
    // ============================================================
    $parType = Vente::query()
      ->join('clients', 'ventes.client_id', '=', 'clients.id')
      ->whereNull('ventes.annulee_at')
      ->whereBetween('ventes.created_at', [$debut, $fin])
      ->whereNotNull('ventes.client_id')
      ->selectRaw('
                clients.type_client,
                COUNT(DISTINCT clients.id) as nb_clients,
                COUNT(ventes.id) as nb_ventes,
                SUM(ventes.total) as ca
            ')
      ->groupBy('clients.type_client')
      ->get()
      ->map(fn($r) => [
        'type'       => $r->type_client,
        'nb_clients' => (int) $r->nb_clients,
        'nb_ventes'  => (int) $r->nb_ventes,
        'ca'         => (float) $r->ca,
      ]);

    // ============================================================
    // 4. TOP 10 DÉBITEURS (dette actuelle)
    // ============================================================
    $topDebiteurs = Client::query()
      ->where('solde_actuel', '>', 0)
      ->orderByDesc('solde_actuel')
      ->limit(10)
      ->get(['id', 'nom', 'telephone', 'solde_actuel', 'type_client'])
      ->map(fn($c) => [
        'id'          => $c->id,
        'nom'         => $c->nom,
        'telephone'   => $c->telephone,
        'type_client' => $c->type_client,
        'dette'       => (float) $c->solde_actuel,
      ]);

    // ============================================================
    // 5. BALANCE ÂGÉE DES DETTES
    // ============================================================
    $balanceAgee = [
      '0-30'  => 0.0,
      '31-60' => 0.0,
      '61-90' => 0.0,
      '+90'   => 0.0,
    ];

    Vente::query()
      ->whereNull('annulee_at')
      ->where('reste_a_payer', '>', 0)
      ->whereNotNull('client_id')
      ->selectRaw('reste_a_payer, DATEDIFF(NOW(), created_at) as jours')
      ->get()
      ->each(function ($v) use (&$balanceAgee) {
        $jours = (int) $v->jours;
        $montant = (float) $v->reste_a_payer;

        if ($jours <= 30)      $balanceAgee['0-30']  += $montant;
        elseif ($jours <= 60)  $balanceAgee['31-60'] += $montant;
        elseif ($jours <= 90)  $balanceAgee['61-90'] += $montant;
        else                   $balanceAgee['+90']   += $montant;
      });

    // ============================================================
    // 6. REMBOURSEMENTS SUR LA PÉRIODE
    // ============================================================
    $remboursements = CreditTransaction::query()
      ->where('type', 'remboursement')
      ->whereBetween('created_at', [$debut, $fin])
      ->selectRaw('COUNT(*) as nb, COALESCE(SUM(ABS(montant)), 0) as total')
      ->first();

    // ============================================================
    // 7. ÉVOLUTION DE LA DETTE GLOBALE (par jour)
    // ============================================================
    $evolutionDette = CreditTransaction::query()
      ->whereBetween('created_at', [$debut, $fin])
      ->selectRaw('
                DATE(created_at) as jour,
                SUM(CASE WHEN montant > 0 THEN montant ELSE 0 END) as credits,
                SUM(CASE WHEN montant < 0 THEN ABS(montant) ELSE 0 END) as remboursements
            ')
      ->groupBy('jour')
      ->orderBy('jour')
      ->get()
      ->map(fn($e) => [
        'jour'          => $e->jour,
        'credits'       => (float) $e->credits,
        'remboursements' => (float) $e->remboursements,
        'solde'         => (float) $e->credits - (float) $e->remboursements,
      ]);

    return Inertia::render('rapports/Clients', [
      'totaux'          => $totaux,
      'topClients'      => $topClients,
      'parType'         => $parType,
      'topDebiteurs'    => $topDebiteurs,
      'balanceAgee'     => $balanceAgee,
      'remboursements'  => [
        'nb'    => (int) $remboursements->nb,
        'total' => (float) $remboursements->total,
      ],
      'evolutionDette'  => $evolutionDette,
      'filters'         => [
        'date_debut' => $dateDebut,
        'date_fin'   => $dateFin,
      ],
    ]);
  }

  public function export(Request $request, ExportService $export)
  {
    $clients = \App\Models\Client::query()
      ->withCount('ventes')
      ->orderByDesc('solde_actuel')
      ->get();

    $entetes = ['Client', 'Téléphone', 'Type', 'Nb ventes', 'Solde dû', 'Statut'];

    $lignes = $clients->map(fn($c) => [
      $c->nom,
      $c->telephone ?? '—',
      $c->type_client === 'gros' ? 'Grossiste' : 'Détail',
      $c->ventes_count,
      (float) $c->solde_actuel,
      $c->solde_actuel > 0 ? 'Débiteur' : 'À jour',
    ])->toArray();

    $format = $request->input('format', 'xlsx');
    return $export->exporter("rapport-clients-" . now()->format('Y-m-d'), $entetes, $lignes, $format, [
      'titre' => 'Rapport clients',
      'meta'  => ['Généré le' => now()->format('d/m/Y H:i')],
    ]);
  }
}
