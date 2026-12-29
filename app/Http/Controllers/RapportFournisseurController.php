<?php

namespace App\Http\Controllers;

use App\Models\CommandeFournisseur;
use App\Models\FactureFournisseur;
use App\Models\Fournisseur;
use App\Models\Paiement;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class RapportFournisseurController extends Controller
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

        $statutsExclus = FactureFournisseur::STATUTS_NON_COMPTABILISES;

        // Expression SQL : dû d'une facture = max(montant_ttc - paiements, 0)
        $factureDue = "GREATEST(
            ff.montant_ttc - COALESCE((
                SELECT SUM(p.montant)
                FROM paiements_fournisseurs p
                WHERE p.facture_fournisseur_id = ff.id
            ), 0),
            0
        )";

        // ============================================================
        // 1. SYNTHÈSE GLOBALE
        // ============================================================

        // Total facturé sur la période
        $totalFacture = (float) FactureFournisseur::query()
            ->whereNull('deleted_at')
            ->whereNotIn('statut', $statutsExclus)
            ->whereBetween('date_facture', [$debut, $fin])
            ->sum('montant_ttc');

        // Total payé sur la période
        $totalPaye = (float) DB::table('paiements_fournisseurs')
            ->whereBetween('date_paiement', [$debut, $fin])
            ->sum('montant');

        // Dû actuel (toutes périodes confondues)
        $totalDu = (float) DB::table('factures_fournisseurs as ff')
            ->whereNull('ff.deleted_at')
            ->whereNotIn('ff.statut', $statutsExclus)
            ->selectRaw("COALESCE(SUM($factureDue), 0) as total")
            ->value('total');

        // Nombre de fournisseurs actifs
        $nbFournisseurs = Fournisseur::actif()->count();

        // ============================================================
        // 2. TOP FOURNISSEURS PAR DÛ
        // ============================================================
        $topDus = DB::table('factures_fournisseurs as ff')
            ->join('fournisseurs as f', 'f.id', '=', 'ff.fournisseur_id')
            ->whereNull('ff.deleted_at')
            ->whereNotIn('ff.statut', $statutsExclus)
            ->selectRaw("
                f.id,
                f.nom,
                COALESCE(SUM($factureDue), 0) as solde_du,
                COUNT(ff.id) as nb_factures
            ")
            ->groupBy('f.id', 'f.nom')
            ->havingRaw("solde_du > 0")
            ->orderByDesc('solde_du')
            ->limit(10)
            ->get()
            ->map(fn($r) => [
                'id'          => $r->id,
                'nom'         => $r->nom,
                'solde_du'    => (float) $r->solde_du,
                'nb_factures' => (int) $r->nb_factures,
            ]);

        // ============================================================
        // 3. ÉVOLUTION MENSUELLE (6 derniers mois)
        // ============================================================
        $evolutionMensuelle = DB::table('factures_fournisseurs as ff')
            ->whereNull('ff.deleted_at')
            ->whereNotIn('ff.statut', $statutsExclus)
            ->where('ff.date_facture', '>=', now()->subMonths(6)->startOfMonth())
            ->selectRaw('
                DATE_FORMAT(ff.date_facture, "%Y-%m") as mois,
                COUNT(*) as nb_factures,
                SUM(ff.montant_ttc) as facture,
                COALESCE(SUM((
                    SELECT SUM(p.montant)
                    FROM paiements_fournisseurs p
                    WHERE p.facture_fournisseur_id = ff.id
                )), 0) as paye
            ')
            ->groupBy('mois')
            ->orderBy('mois')
            ->get()
            ->map(fn($m) => [
                'mois'        => $m->mois,
                'nb_factures' => (int) $m->nb_factures,
                'facture'     => (float) $m->facture,
                'paye'        => (float) $m->paye,
            ]);

        // ============================================================
        // 4. DÉTAIL PAR FOURNISSEUR (paginé)
        // ============================================================
        $parFournisseur = Fournisseur::query()
            ->select(['id', 'nom', 'telephone', 'email', 'actif'])
            ->selectRaw("(
                SELECT COALESCE(SUM($factureDue), 0)
                FROM factures_fournisseurs ff
                WHERE ff.fournisseur_id = fournisseurs.id
                  AND ff.deleted_at IS NULL
                  AND ff.statut NOT IN (" . implode(',', array_fill(0, count($statutsExclus), '?')) . ")
            ) as solde_du", $statutsExclus)
            ->selectRaw("(
                SELECT COALESCE(SUM(ff.montant_ttc), 0)
                FROM factures_fournisseurs ff
                WHERE ff.fournisseur_id = fournisseurs.id
                  AND ff.deleted_at IS NULL
                  AND ff.statut NOT IN (" . implode(',', array_fill(0, count($statutsExclus), '?')) . ")
                  AND ff.date_facture BETWEEN ? AND ?
            ) as facture_periode", [...$statutsExclus, $debut, $fin])
            ->selectRaw("(
                SELECT COALESCE(SUM(p.montant), 0)
                FROM paiements_fournisseurs p
                JOIN factures_fournisseurs ff ON ff.id = p.facture_fournisseur_id
                WHERE ff.fournisseur_id = fournisseurs.id
                  AND ff.deleted_at IS NULL
                  AND ff.statut NOT IN (" . implode(',', array_fill(0, count($statutsExclus), '?')) . ")
                  AND p.date_paiement BETWEEN ? AND ?
            ) as paye_periode", [...$statutsExclus, $debut, $fin])
            ->orderByDesc('solde_du')
            ->paginate(25)
            ->withQueryString()
            ->through(fn(Fournisseur $f) => [
                'id'             => $f->id,
                'nom'            => $f->nom,
                'telephone'      => $f->telephone,
                'email'          => $f->email,
                'actif'          => (bool) $f->actif,
                'solde_du'       => (float) $f->solde_du,
                'facture_periode'=> (float) $f->facture_periode,
                'paye_periode'   => (float) $f->paye_periode,
            ]);

        return Inertia::render('rapports/Fournisseurs', [
            'synthese' => [
                'total_facture'    => $totalFacture,
                'total_paye'       => $totalPaye,
                'total_du'         => $totalDu,
                'nb_fournisseurs'  => $nbFournisseurs,
            ],
            'topDus'             => $topDus,
            'evolutionMensuelle' => $evolutionMensuelle,
            'parFournisseur'     => $parFournisseur,
            'filters'            => [
                'date_debut' => $dateDebut,
                'date_fin'   => $dateFin,
            ],
        ]);
    }
}
