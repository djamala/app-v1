<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Produit;
use App\Models\Vente;
use App\Models\VenteLigne;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $aujourdhui = Carbon::today();
        $debutMois = Carbon::now()->startOfMonth();
        $debut30j = Carbon::now()->subDays(30);

        // ============================================================
        // 1. VENTES DU JOUR
        // ============================================================
        $ventesJour = Vente::whereNull('annulee_at')
            ->whereDate('created_at', $aujourdhui)
            ->selectRaw('COUNT(*) as nb, COALESCE(SUM(total), 0) as ca, COALESCE(AVG(total), 0) as panier')
            ->first();

        // ============================================================
        // 2. VENTES DU MOIS (vs mois dernier)
        // ============================================================
        $caMois = (float) Vente::whereNull('annulee_at')
            ->where('created_at', '>=', $debutMois)
            ->sum('total');

        $caMoisDernier = (float) Vente::whereNull('annulee_at')
            ->whereBetween('created_at', [
                Carbon::now()->subMonth()->startOfMonth(),
                Carbon::now()->subMonth()->endOfMonth()
            ])
            ->sum('total');

        $evolutionMois = $caMoisDernier > 0
            ? round((($caMois - $caMoisDernier) / $caMoisDernier) * 100, 1)
            : 0;

        // ============================================================
        // 3. TRÉSORERIE / CRÉANCES
        // ============================================================
        $encaisseMois = (float) Vente::whereNull('annulee_at')
            ->where('created_at', '>=', $debutMois)
            ->sum('montant_paye');

        $creancesTotales = (float) Client::where('solde_actuel', '>', 0)->sum('solde_actuel');
        $nbDebiteurs = Client::where('solde_actuel', '>', 0)->count();

        // ============================================================
        // 4. ALERTES STOCK
        // ============================================================
        $produitsEnAlerte = Produit::enAlerte()
            ->join('stocks', 'produits.id', '=', 'stocks.produit_id')
            ->select('produits.*', 'stocks.quantite as stock_quantite')
            ->orderBy('stocks.quantite')
            ->limit(5)
            ->get()
            ->map(fn ($p) => [
                'id'       => $p->id,
                'nom'      => $p->nom,
                'quantite' => (int) $p->stock_quantite,
                'seuil'    => (int) $p->seuil_alerte,
            ]);

        $nbAlertes = Produit::enAlerte()->count();

        // ============================================================
        // 5. ÉVOLUTION CA (30 derniers jours)
        // ============================================================
        $evolution = Vente::whereNull('annulee_at')
            ->where('created_at', '>=', $debut30j)
            ->selectRaw('DATE(created_at) as jour, SUM(total) as ca')
            ->groupBy('jour')
            ->orderBy('jour')
            ->get()
            ->map(fn ($r) => ['jour' => $r->jour, 'ca' => (float) $r->ca]);

        // ============================================================
        // 6. TOP 5 PRODUITS (30 derniers jours)
        // ============================================================
        $topProduits = VenteLigne::query()
            ->join('ventes', 'vente_lignes.vente_id', '=', 'ventes.id')
            ->join('produits', 'vente_lignes.produit_id', '=', 'produits.id')
            ->whereNull('ventes.annulee_at')
            ->where('ventes.created_at', '>=', $debut30j)
            ->selectRaw('produits.nom, SUM(vente_lignes.quantite) as quantite, SUM(vente_lignes.sous_total) as ca')
            ->groupBy('produits.id', 'produits.nom')
            ->orderByDesc('quantite')
            ->limit(5)
            ->get();

        return Inertia::render('Dashboard', [
            'ventesJour' => [
                'nb' => (int) $ventesJour->nb,
                'ca' => (float) $ventesJour->ca,
                'panier' => (float) $ventesJour->panier,
            ],
            'mois' => [
                'ca' => $caMois,
                'evolution' => $evolutionMois,
                'encaisse' => $encaisseMois,
            ],
            'creances' => [
                'total' => $creancesTotales,
                'nb_debiteurs' => $nbDebiteurs,
            ],
            'alertes' => [
                'produits' => $produitsEnAlerte,
                'nb' => $nbAlertes,
            ],
            'evolution' => $evolution,
            'topProduits' => $topProduits,
        ]);
    }
}
