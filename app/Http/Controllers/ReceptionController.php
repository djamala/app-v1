<?php

namespace App\Http\Controllers;

use App\Models\FactureFournisseur;
use App\Models\Fournisseur;
use App\Models\Reception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class ReceptionController extends Controller
{
  /* ============================================================
       LISTE
       ============================================================ */
  // public function index(Request $request)
  // {
  //     $request->validate([
  //         'search'         => 'nullable|string|max:100',
  //         'fournisseur_id' => 'nullable|exists:fournisseurs,id',
  //         'date_debut'     => 'nullable|date_format:Y-m-d',
  //         'date_fin'       => 'nullable|date_format:Y-m-d|after_or_equal:date_debut',
  //         'per_page'       => 'nullable|integer|in:10,25,50,100',
  //         'sort'           => 'nullable|in:numero_reception,date_reception,montant_total',
  //         'direction'      => 'nullable|in:asc,desc',
  //     ]);

  //     // Filtres communs
  //     $filtered = Reception::query()
  //         ->when(
  //             $request->filled('search'),
  //             fn ($q) => $q->where('numero_reception', 'like', '%' . $request->input('search') . '%')
  //         )
  //         ->when(
  //             $request->filled('fournisseur_id'),
  //             fn ($q) => $q->whereHas(
  //                 'commande',
  //                 fn ($c) => $c->where('fournisseur_id', $request->integer('fournisseur_id'))
  //             )
  //         )
  //         ->when(
  //             $request->filled('date_debut'),
  //             fn ($q) => $q->whereDate('date_reception', '>=', $request->input('date_debut'))
  //         )
  //         ->when(
  //             $request->filled('date_fin'),
  //             fn ($q) => $q->whereDate('date_reception', '<=', $request->input('date_fin'))
  //         );

  //     // Tri
  //     $sort = in_array($request->input('sort'), [
  //         'numero_reception',
  //         'date_reception',
  //         'montant_total',
  //     ], true) ? $request->input('sort') : 'date_reception';

  //     $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';

  //     // Requête liste
  //     $listQuery = (clone $filtered)
  //         ->with([
  //             'commande:id,numero_commande,fournisseur_id',
  //             'commande.fournisseur:id,nom',
  //             'user:id,name',
  //         ])
  //         ->withCount('lignes')
  //         ->withSum('lignes as lignes_sum_sous_total', 'sous_total') // ← alias explicite
  //         ->orderBy(
  //             $sort === 'montant_total' ? 'lignes_sum_sous_total' : $sort,
  //             $direction
  //         );

  //     $receptions = $listQuery
  //         ->paginate($request->integer('per_page', 25))
  //         ->withQueryString()
  //         ->through(fn (Reception $r) => [
  //             'id'               => $r->id,
  //             'uuid'             => $r->uuid,
  //             'numero_reception' => $r->numero_reception,
  //             'date_reception'   => $r->date_reception?->toDateString(),
  //             'statut'           => $r->statut,
  //             'commande'         => $r->commande?->only(['id', 'numero_commande']),
  //             'fournisseur'      => $r->commande?->fournisseur?->only(['id', 'nom']),
  //             'user'             => $r->user?->only(['id', 'name']),
  //             'lignes_count'     => (int) $r->lignes_count,
  //             'montant_total'    => (float) ($r->lignes_sum_sous_total ?? 0),
  //         ]);

  //     // Totaux
  //     $totaux = [
  //         'total_receptions' => (clone $filtered)->count(),
  //         'ce_mois'          => (clone $filtered)
  //             ->whereMonth('date_reception', now()->month)
  //             ->whereYear('date_reception', now()->year)
  //             ->count(),
  //         'montant_total'    => (float) DB::table('reception_lignes')
  //             ->whereIn('reception_id', (clone $filtered)->select('receptions.id'))
  //             ->sum('sous_total'),
  //     ];

  //     return Inertia::render('receptions/Index', [
  //         'receptions'   => $receptions,
  //         'totaux'       => $totaux,
  //         'fournisseurs' => Fournisseur::actif()->orderBy('nom')->get(['id', 'nom']),
  //         'filters'      => [
  //             'search'         => $request->search,
  //             'fournisseur_id' => $request->fournisseur_id,
  //             'date_debut'     => $request->date_debut,
  //             'date_fin'       => $request->date_fin,
  //             'sort'           => $sort,
  //             'direction'      => $direction,
  //             'per_page'       => $request->integer('per_page', 25),
  //         ],
  //     ]);
  // }

  public function index(Request $request)
  {
    $request->validate([
      'search'         => 'nullable|string|max:100',
      'fournisseur_id' => 'nullable|exists:fournisseurs,id',
      'date_debut'     => 'nullable|date_format:Y-m-d',
      'date_fin'       => 'nullable|date_format:Y-m-d|after_or_equal:date_debut',
      'per_page'       => 'nullable|integer|in:10,25,50,100',
      'sort'           => 'nullable|in:numero_reception,date_reception,montant_total',
      'direction'      => 'nullable|in:asc,desc',
      'facturation'    => 'nullable|in:non_facturee,partielle,facturee',
    ]);

    // Statuts de facture qui ne comptent pas (à adapter à vos valeurs réelles)
    $statutsExclus = FactureFournisseur::STATUTS_NON_COMPTABILISES;

    // Filtres communs
    $filtered = Reception::query()
      ->when(
        $request->filled('search'),
        fn($q) => $q->where('numero_reception', 'like', '%' . $request->input('search') . '%')
      )
      ->when(
        $request->filled('fournisseur_id'),
        fn($q) => $q->whereHas(
          'commande',
          fn($c) => $c->where('fournisseur_id', $request->integer('fournisseur_id'))
        )
      )
      ->when(
        $request->filled('date_debut'),
        fn($q) => $q->whereDate('date_reception', '>=', $request->input('date_debut'))
      )
      ->when(
        $request->filled('date_fin'),
        fn($q) => $q->whereDate('date_reception', '<=', $request->input('date_fin'))
      )
      // Filtre de facturation (comparaison montant facturé / montant reçu)
      ->when($request->filled('facturation'), function ($q) use ($request, $statutsExclus) {
        $placeholders = implode(',', array_fill(0, count($statutsExclus), '?'));

        $facture = "COALESCE((
                SELECT SUM(fr.montant_affecte)
                FROM facture_receptions fr
                JOIN factures_fournisseurs ff ON ff.id = fr.facture_fournisseur_id
                WHERE fr.reception_id = receptions.id
                  AND ff.deleted_at IS NULL
                  AND ff.statut NOT IN ($placeholders)
            ), 0)";

        $total = "COALESCE((
                SELECT SUM(rl.sous_total)
                FROM reception_lignes rl
                WHERE rl.reception_id = receptions.id
            ), 0)";

        match ($request->input('facturation')) {
          'non_facturee' => $q->whereRaw("$facture <= 0", $statutsExclus),
          'partielle'    => $q->whereRaw("$facture > 0 AND $facture + 0.01 < $total", [...$statutsExclus, ...$statutsExclus]),
          'facturee'     => $q->whereRaw("$facture > 0 AND $facture + 0.01 >= $total", [...$statutsExclus, ...$statutsExclus]),
        };
      });

    // Tri
    $sort = in_array($request->input('sort'), [
      'numero_reception',
      'date_reception',
      'montant_total',
    ], true) ? $request->input('sort') : 'date_reception';

    $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';

    // Requête liste
    $listQuery = (clone $filtered)
      ->with([
        'commande:id,numero_commande,fournisseur_id',
        'commande.fournisseur:id,nom',
        'user:id,name',
      ])
      ->withCount('lignes')
      ->withSum('lignes as lignes_sum_sous_total', 'sous_total')
      ->withSum(['factures as montant_facture' => function ($q) {
        $q->whereNull('factures_fournisseurs.deleted_at')
          ->whereIn('factures_fournisseurs.statut', FactureFournisseur::STATUTS_COMPTABILISES);
      }], 'facture_receptions.montant_affecte')
      ->orderBy(
        $sort === 'montant_total' ? 'lignes_sum_sous_total' : $sort,
        $direction
      );

    $receptions = $listQuery
      ->paginate($request->integer('per_page', 25))
      ->withQueryString()
      ->through(function (Reception $r) {
        $total   = (float) ($r->lignes_sum_sous_total ?? 0);
        $facture = (float) ($r->montant_facture ?? 0);

        $statutFacturation = match (true) {
          $facture <= 0            => 'non_facturee',
          $facture + 0.01 < $total => 'partielle',
          default                  => 'facturee',
        };

        return [
          'id'                 => $r->id,
          'uuid'               => $r->uuid,
          'numero_reception'   => $r->numero_reception,
          'date_reception'     => $r->date_reception?->toDateString(),
          'statut'             => $r->statut,
          'commande'           => $r->commande?->only(['id', 'numero_commande']),
          'fournisseur'        => $r->commande?->fournisseur?->only(['id', 'nom']),
          'user'               => $r->user?->only(['id', 'name']),
          'lignes_count'       => (int) $r->lignes_count,
          'montant_total'      => $total,
          'montant_facture'    => $facture,
          'statut_facturation' => $statutFacturation,
        ];
      });

    // Totaux
    $totaux = [
      'total_receptions' => (clone $filtered)->count(),
      'ce_mois'          => (clone $filtered)
        ->whereMonth('date_reception', now()->month)
        ->whereYear('date_reception', now()->year)
        ->count(),
      'montant_total'    => (float) DB::table('reception_lignes')
        ->whereIn('reception_id', (clone $filtered)->select('receptions.id'))
        ->sum('sous_total'),
    ];

    return Inertia::render('receptions/Index', [
      'receptions'   => $receptions,
      'totaux'       => $totaux,
      'fournisseurs' => Fournisseur::actif()->orderBy('nom')->get(['id', 'nom']),
      'filters'      => [
        'search'         => $request->search,
        'fournisseur_id' => $request->fournisseur_id,
        'date_debut'     => $request->date_debut,
        'date_fin'       => $request->date_fin,
        'facturation'    => $request->input('facturation'),
        'sort'           => $sort,
        'direction'      => $direction,
        'per_page'       => $request->integer('per_page', 25),
      ],
    ]);
  }

  /* ============================================================
       DÉTAIL
       ============================================================ */
  public function show(Reception $reception)
  {
    $reception->load([
      'commande.fournisseur:id,nom',
      'commande.user:id,name',
      'lignes.commandeLigne.produit' => fn($q) => $q->select('id', 'nom', 'categorie_id', 'unite_id'),
      'lignes.commandeLigne.produit.categorie:id,nom',
      'lignes.commandeLigne.produit.unite:id,nom,symbole',
      'user:id,name',
      'factures' => function ($q) {
        $q->select('factures_fournisseurs.id', 'numero_facture', 'montant_ttc', 'statut', 'date_facture')
          ->withPivot('montant_affecte'); // ← charge le pivot
      },
    ]);

    return Inertia::render('receptions/Show', [
      'reception' => [
        'id'               => $reception->id,
        'uuid'             => $reception->uuid,
        'numero_reception' => $reception->numero_reception,
        'date_reception'   => $reception->date_reception?->toDateString(),
        'statut'           => $reception->statut,
        'note'             => $reception->note,
        'created_at'       => $reception->created_at?->toIso8601String(),
        'user'             => $reception->user?->only(['id', 'name']),
        'commande'         => $reception->commande?->only(['id', 'numero_commande']),
        'fournisseur'      => $reception->commande?->fournisseur?->only(['id', 'nom']),

        'lignes' => $reception->lignes->map(fn($l) => [
          'id'                      => $l->id,
          'quantite_recue'          => (int) $l->quantite_recue,
          'quantite_restante_avant' => (int) $l->quantite_restante_avant,
          'prix_unitaire_reel'      => (float) $l->prix_unitaire_reel,
          'ecart_prix'              => (float) $l->ecart_prix,
          'sous_total'              => (float) $l->sous_total,
          'note_ecart'              => $l->note_ecart,
          'produit'                 => $l->commandeLigne?->produit ? [
            'id'        => $l->commandeLigne->produit->id,
            'nom'       => $l->commandeLigne->produit->nom,
            'categorie' => $l->commandeLigne->produit->categorie?->only(['id', 'nom']),
            'unite'     => $l->commandeLigne->produit->unite?->only(['id', 'nom', 'symbole']),
          ] : null,
          'commande_ligne' => $l->commandeLigne ? [
            'id'                 => $l->commandeLigne->id,
            'prix_unitaire'      => (float) $l->commandeLigne->prix_unitaire,
            'quantite_commandee' => (int) $l->commandeLigne->quantite_commandee,
          ] : null,
        ]),

        'factures' => $reception->factures->map(fn($f) => [
          'id'              => $f->id,
          'numero_facture'  => $f->numero_facture,
          'montant_ttc'     => (float) $f->montant_ttc,
          'montant_affecte' => (float) ($f->pivot->montant_affecte ?? 0),
          'statut'          => $f->statut,
          'date_facture'    => $f->date_facture?->toDateString(),
        ]),
      ],
    ]);
  }
}
