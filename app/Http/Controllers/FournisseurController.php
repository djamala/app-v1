<?php

namespace App\Http\Controllers;

use App\Models\CommandeFournisseur;
use App\Models\FactureFournisseur;
use App\Models\Fournisseur;
use App\Services\FournisseurService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class FournisseurController extends Controller
{
  public function __construct(
    private FournisseurService $fournisseurService
  ) {}

  /* ============================================================
       LISTE
       ============================================================ */
  // public function index(Request $request)
  // {
  //   $request->validate([
  //     'search'    => 'nullable|string|max:100',
  //     'actif'     => 'nullable|in:0,1',
  //     'per_page'  => 'nullable|integer|in:10,25,50,100',
  //     'sort'      => 'nullable|in:nom,created_at',
  //     'direction' => 'nullable|in:asc,desc',
  //   ]);

  //   $query = Fournisseur::query()
  //     ->withCount(['commandes', 'paiements'])
  //     ->withSum(['commandes as solde_du' => fn($q) => $q->where('statut', '!=', 'annulee')], 'reste_a_payer');

  //   if ($request->filled('search')) {
  //     $query->recherche($request->input('search'));
  //   }
  //   if ($request->filled('actif')) {
  //     $query->where('actif', (bool) $request->input('actif'));
  //   }

  //   $sort = in_array($request->input('sort'), ['nom', 'created_at'], true)
  //     ? $request->input('sort')
  //     : 'nom';
  //   $direction = $request->input('direction') === 'desc' ? 'desc' : 'asc';

  //   $fournisseurs = $query
  //     ->orderBy($sort, $direction)
  //     ->paginate($request->integer('per_page', 25))
  //     ->withQueryString()
  //     ->through(fn(Fournisseur $f) => [
  //       'id'                 => $f->id,
  //       'nom'                => $f->nom,
  //       'contact'            => $f->contact,
  //       'telephone'          => $f->telephone,
  //       'email'              => $f->email,
  //       'adresse'            => $f->adresse,
  //       'actif'              => (bool) $f->actif,
  //       'commandes_count'    => (int) $f->commandes_count,
  //       'paiements_count'    => (int) $f->paiements_count,
  //       'solde_du'           => (float) ($f->solde_du ?? 0),
  //       'created_at'         => $f->created_at->toIso8601String(),
  //     ]);

  //   $totaux = [
  //     'total_fournisseurs' => Fournisseur::actif()->count(),
  //     'total_solde_du'     => (float) CommandeFournisseur::query()
  //       ->whereNotIn('statut', ['annulee'])
  //       ->sum('reste_a_payer'),
  //     // 'total_solde_du'     => (float) Fournisseur::query()
  //     //     ->whereHas('commandes', fn ($q) => $q->where('statut', '!=', 'annulee')->where('reste_a_payer', '>', 0))
  //     //     ->sum(fn ($f) => $f->solde_du),
  //   ];

  //   return Inertia::render('fournisseurs/Index', [
  //     'fournisseurs' => $fournisseurs,
  //     'totaux'       => $totaux,
  //     'filters'      => [
  //       'search'    => $request->search,
  //       'actif'     => $request->actif,
  //       'sort'      => $sort,
  //       'direction' => $direction,
  //       'per_page'  => $request->integer('per_page', 25),
  //     ],
  //   ]);
  // }

  public function index(Request $request)
  {
    $request->validate([
      'search'    => 'nullable|string|max:100',
      'actif'     => 'nullable|in:0,1',
      'per_page'  => 'nullable|integer|in:10,25,50,100',
      'sort'      => 'nullable|in:nom,created_at',
      'direction' => 'nullable|in:asc,desc',
    ]);

    $statutsExclus = FactureFournisseur::STATUTS_NON_COMPTABILISES;
    $placeholders  = implode(',', array_fill(0, count($statutsExclus), '?'));

    $factureDue = "GREATEST(
        ff.montant_ttc - COALESCE((
            SELECT SUM(p.montant)
            FROM paiements_fournisseurs p
            WHERE p.facture_fournisseur_id = ff.id
        ), 0),
        0
    )";

    $soldeDuSubquery = "
        SELECT COALESCE(SUM($factureDue), 0)
        FROM factures_fournisseurs ff
        WHERE ff.fournisseur_id = fournisseurs.id
          AND ff.deleted_at IS NULL
          AND ff.statut NOT IN ($placeholders)
    ";

    $query = Fournisseur::query()
    ->withCount(['commandes', 'paiements'])
    ->select('fournisseurs.*')
    ->selectRaw("($soldeDuSubquery) as solde_du", $statutsExclus);

    if ($request->filled('search')) {
      $query->recherche($request->input('search'));
    }
    if ($request->filled('actif')) {
      $query->where('actif', (bool) $request->input('actif'));
    }

    $sort = in_array($request->input('sort'), ['nom', 'created_at'], true)
      ? $request->input('sort')
      : 'nom';
    $direction = $request->input('direction') === 'desc' ? 'desc' : 'asc';

    $fournisseurs = $query
      ->orderBy($sort, $direction)
      ->paginate($request->integer('per_page', 25))
      ->withQueryString()
      ->through(fn(Fournisseur $f) => [
        'id'              => $f->id,
        'nom'             => $f->nom,
        'contact'         => $f->contact,
        'telephone'       => $f->telephone,
        'email'           => $f->email,
        'adresse'         => $f->adresse,
        'actif'           => (bool) $f->actif,
        'commandes_count' => (int) $f->commandes->count(),
        'paiements_count' => (int) $f->paiements->count(),
        'solde_du'        => (float) ($f->solde_du ?? 0),
        'created_at'      => $f->created_at->toIso8601String(),
      ]);

    // Total global calculé avec exactement la même formule
    $totalSoldeDu = (float) DB::table('factures_fournisseurs as ff')
      ->whereNull('ff.deleted_at')
      ->whereNotIn('ff.statut', $statutsExclus)
      ->selectRaw("COALESCE(SUM($factureDue), 0) as total")
      ->value('total');

    $totaux = [
      'total_fournisseurs' => Fournisseur::actif()->count(),
      'total_solde_du'     => $totalSoldeDu,
    ];


    return Inertia::render('fournisseurs/Index', [
      'fournisseurs' => $fournisseurs,
      'totaux'       => $totaux,
      'filters'      => [
        'search'    => $request->search,
        'actif'     => $request->actif,
        'sort'      => $sort,
        'direction' => $direction,
        'per_page'  => $request->integer('per_page', 25),
      ],
    ]);
  }

  /* ============================================================
       FORMULAIRE CRÉATION
       ============================================================ */
  public function create()
  {
    return Inertia::render('fournisseurs/Create');
  }

  /* ============================================================
       ENREGISTREMENT
       ============================================================ */
  public function store(Request $request)
  {
    $validated = $request->validate([
      'nom'       => 'required|string|max:255',
      'contact'   => 'nullable|string|max:255',
      'telephone' => 'nullable|string|max:50',
      'email'     => 'nullable|email|max:255',
      'adresse'   => 'nullable|string|max:255',
      'note'      => 'nullable|string|max:1000',
      'actif'     => 'boolean',
    ]);

    $this->fournisseurService->creer($validated);

    return redirect()
      ->route('fournisseurs.index')
      ->with('success', 'Fournisseur créé.');
  }

  /* ============================================================
       DÉTAIL
       ============================================================ */
  public function show(Fournisseur $fournisseur)
  {
    $fournisseur->load([
      'commandes' => fn($q) => $q->withCount('lignes')->latest()->limit(20),
      'paiements' => fn($q) => $q->latest()->limit(20),
    ]);

    return Inertia::render('fournisseurs/Show', [
      'fournisseur' => [
        'id'           => $fournisseur->id,
        'nom'          => $fournisseur->nom,
        'contact'      => $fournisseur->contact,
        'telephone'    => $fournisseur->telephone,
        'email'        => $fournisseur->email,
        'adresse'      => $fournisseur->adresse,
        'note'         => $fournisseur->note,
        'actif'        => (bool) $fournisseur->actif,
        'solde_du'     => $fournisseur->solde_du,
        'commandes'    => $fournisseur->commandes->map(fn($c) => [
          'id'                => $c->id,
          'numero_commande'   => $c->numero_commande,
          'statut'            => $c->statut,
          'libelle_statut'    => $c->libelle_statut,
          'date_commande'     => $c->date_commande?->toDateString(),
          'total'             => (float) $c->total,
          'reste_a_payer'     => (float) $c->reste_a_payer,
          'lignes_count'      => (int) $c->lignes_count,
        ]),
        'paiements'    => $fournisseur->paiements->map(fn($p) => [
          'id'              => $p->id,
          'montant'         => (float) $p->montant,
          'mode_paiement'   => $p->mode_paiement,
          'libelle_mode'    => $p->libelle_mode,
          'reference'       => $p->reference,
          'date_paiement'   => $p->date_paiement?->toDateString(),
          'note'            => $p->note,
        ]),
      ],
    ]);
  }

  /* ============================================================
       FORMULAIRE ÉDITION
       ============================================================ */
  public function edit(Fournisseur $fournisseur)
  {
    return Inertia::render('fournisseurs/Edit', [
      'fournisseur' => $fournisseur->only([
        'id',
        'nom',
        'contact',
        'telephone',
        'email',
        'adresse',
        'note',
        'actif',
      ]),
    ]);
  }

  /* ============================================================
       MISE À JOUR
       ============================================================ */
  public function update(Request $request, Fournisseur $fournisseur)
  {
    $validated = $request->validate([
      'nom'       => 'required|string|max:255',
      'contact'   => 'nullable|string|max:255',
      'telephone' => 'nullable|string|max:50',
      'email'     => 'nullable|email|max:255',
      'adresse'   => 'nullable|string|max:255',
      'note'      => 'nullable|string|max:1000',
      'actif'     => 'boolean',
    ]);

    $this->fournisseurService->mettreAJour($fournisseur, $validated);

    return redirect()
      ->route('fournisseurs.show', $fournisseur->id)
      ->with('success', 'Fournisseur mis à jour.');
  }

  /* ============================================================
       DÉSACTIVATION
       ============================================================ */
  public function destroy(Fournisseur $fournisseur)
  {
    try {
      $this->fournisseurService->desactiver($fournisseur);
    } catch (\App\Exceptions\VenteException $e) {
      return back()->withErrors(['fournisseur' => $e->getMessage()]);
    }

    return redirect()
      ->route('fournisseurs.index')
      ->with('success', 'Fournisseur désactivé.');
  }

  /* ============================================================
       PAIEMENT
       ============================================================ */
  public function paiement(Request $request, Fournisseur $fournisseur)
  {
    $validated = $request->validate([
      'montant'                 => 'required|numeric|min:1',
      'commande_fournisseur_id' => 'nullable|exists:commandes_fournisseurs,id',
      'mode_paiement'           => 'nullable|in:especes,virement,cheque,mobile_money',
      'reference'               => 'nullable|string|max:100',
      'note'                    => 'nullable|string|max:500',
      'date_paiement'           => 'nullable|date',
    ]);

    try {
      $this->fournisseurService->enregistrerPaiement(
        $fournisseur,
        (float) $validated['montant'],
        $validated['commande_fournisseur_id'] ?? null,
        $validated['mode_paiement'] ?? null,
        $validated['reference'] ?? null,
        $validated['note'] ?? null,
        $validated['date_paiement'] ?? null
      );
    } catch (\App\Exceptions\VenteException $e) {
      return back()->withErrors(['montant' => $e->getMessage()]);
    }

    return redirect()
      ->route('fournisseurs.show', $fournisseur->id)
      ->with('success', 'Paiement enregistré.');
  }
}
