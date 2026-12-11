<?php

namespace App\Http\Controllers;

use App\Models\Inventaire;
use App\Models\Produit;
use App\Services\InventaireService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class InventaireController extends Controller
{
  public function __construct(
    private InventaireService $inventaireService
  ) {}

  /* ============================================================
       LISTE
       ============================================================ */
  public function index(Request $request)
  {
    $request->validate([
      'search'     => 'nullable|string|max:100',
      'statut'     => 'nullable|in:brouillon,en_cours,valide,annule',
      'date_debut' => 'nullable|date_format:Y-m-d',
      'date_fin'   => 'nullable|date_format:Y-m-d',
      'per_page'   => 'nullable|integer|in:10,25,50,100',
    ]);

    $query = Inventaire::query()
      ->with(['user:id,name', 'validePar:id,name'])
      ->withCount('lignes');

    if ($request->filled('search')) {
      $query->where('reference', 'like', '%' . $request->input('search') . '%');
    }
    if ($request->filled('statut')) {
      $query->where('statut', $request->input('statut'));
    }
    if ($request->filled('date_debut')) {
      $query->whereDate('date_inventaire', '>=', $request->input('date_debut'));
    }
    if ($request->filled('date_fin')) {
      $query->whereDate('date_inventaire', '<=', $request->input('date_fin'));
    }

    $inventaires = $query
      ->latest('date_inventaire')
      ->paginate($request->integer('per_page', 25))
      ->withQueryString()
      ->through(fn(Inventaire $i) => [
        'id'              => $i->id,
        'reference'       => $i->reference,
        'statut'          => $i->statut,
        'libelle_statut'  => $i->libelle_statut,
        'date_inventaire' => $i->date_inventaire?->toDateString(),
        'date_validation' => $i->date_validation?->toIso8601String(),
        'nb_produits'     => (int) $i->nb_produits,
        'nb_ecarts'       => (int) $i->nb_ecarts,
        'taux_ecart'      => $i->taux_ecart,
        'valeur_ecart'    => (float) $i->valeur_ecart,
        'lignes_count'    => (int) $i->lignes_count,
        'user'            => $i->user?->only(['id', 'name']),
        'valide_par'      => $i->validePar?->only(['id', 'name']),
      ]);

    return Inertia::render('inventaires/Index', [
      'inventaires' => $inventaires,
      'filters'     => [
        'search'     => $request->search,
        'statut'     => $request->statut,
        'date_debut' => $request->date_debut,
        'date_fin'   => $request->date_fin,
        'per_page'   => $request->integer('per_page', 25),
      ],
    ]);
  }

  /* ============================================================
       FORMULAIRE CRÉATION
       ============================================================ */
  public function create()
  {
    return Inertia::render('inventaires/Create', [
      'produits' => Produit::actif()->with('stock')->get()->map(fn($p) => [
        'id'            => $p->id,
        'nom'           => $p->nom,
        'code_barre'    => $p->code_barre,
        'unite'         => $p->unite,
        'stock_actuel'  => (int) ($p->stock?->quantite ?? 0),
        'prix_achat'    => (float) $p->prix_achat,
        'categorie'     => $p->categorie,
      ]),
    ]);
  }

  /* ============================================================
       ENREGISTREMENT
       ============================================================ */
  public function store(Request $request)
  {
    $validated = $request->validate([
      'produit_ids'     => 'nullable|array',
      'produit_ids.*'   => 'exists:produits,id',
      'date_inventaire' => 'nullable|date',
      'note'            => 'nullable|string|max:1000',
    ]);

    $inventaire = $this->inventaireService->creer(
      $validated['produit_ids'] ?? null,
      $validated['date_inventaire'] ?? null,
      $validated['note'] ?? null
    );

    return redirect()
      ->route('inventaires.show', $inventaire->id)
      ->with('success', 'Inventaire créé.');
  }

  /* ============================================================
       DÉTAIL
       ============================================================ */
  public function show(Inventaire $inventaire)
  {
    $inventaire->load([
      'user:id,name',
      'validePar:id,name',
      'lignes.produit.stock',
    ]);

    return Inertia::render('inventaires/Show', [
      'inventaire' => [
        'id'              => $inventaire->id,
        'reference'       => $inventaire->reference,
        'statut'          => $inventaire->statut,
        'libelle_statut'  => $inventaire->libelle_statut,
        'date_inventaire' => $inventaire->date_inventaire?->toDateString(),
        'date_validation' => $inventaire->date_validation?->toIso8601String(),
        'nb_produits'     => (int) $inventaire->nb_produits,
        'nb_ecarts'       => (int) $inventaire->nb_ecarts,
        'valeur_ecart'    => (float) $inventaire->valeur_ecart,
        'note'            => $inventaire->note,
        'user'            => $inventaire->user?->only(['id', 'name']),
        'valide_par'      => $inventaire->validePar?->only(['id', 'name']),
        'lignes'          => $inventaire->lignes->map(fn($l) => [
          'id'                 => $l->id,
          'produit'            => $l->produit?->only(['id', 'nom', 'code_barre', 'unite']),
          'quantite_theorique' => $l->quantite_theorique,
          'quantite_physique'  => $l->quantite_physique,
          'ecart'              => $l->ecart,
          'libelle_ecart'      => $l->libelle_ecart,
          'prix_unitaire'      => (float) $l->prix_unitaire,
          'valeur_ecart'       => (float) $l->valeur_ecart,
          'avec_ecart'         => $l->avec_ecart,
          'est_manque'         => $l->est_manque,
          'est_surplus'        => $l->est_surplus,
          'note'               => $l->note,
        ]),
      ],
    ]);
  }

  /* ============================================================
       DÉMARRER
       ============================================================ */
  public function demarrer(Inventaire $inventaire)
  {
    try {
      $this->inventaireService->demarrer($inventaire);
    } catch (\App\Exceptions\VenteException $e) {
      return back()->withErrors(['statut' => $e->getMessage()]);
    }

    return back()->with('success', 'Inventaire démarré.');
  }

  /* ============================================================
       SAISIR UNE LIGNE
       ============================================================ */
  public function saisirLigne(Request $request, Inventaire $inventaire, int $ligneId)
  {
    $validated = $request->validate([
      'quantite_physique' => 'required|integer|min:0',
      'note'              => 'nullable|string|max:500',
    ]);

    try {
      $this->inventaireService->saisirLigne(
        $inventaire,
        $ligneId,
        $validated['quantite_physique'],
        $validated['note'] ?? null
      );
    } catch (\App\Exceptions\VenteException $e) {
      return back()->withErrors(['quantite_physique' => $e->getMessage()]);
    }

    return back()->with('success', 'Ligne mise à jour.');
  }


  /* ============================================================
   SAISIR UN LOT DE LIGNES (bulk)
   ============================================================ */
  public function saisirLignes(Request $request, Inventaire $inventaire)
  {
    $validated = $request->validate([
      'lignes'                        => 'required|array|min:1',
      'lignes.*.ligne_id'             => 'required|exists:inventaire_lignes,id',
      'lignes.*.quantite_physique'    => 'required|integer|min:0',
      'lignes.*.note'                 => 'nullable|string|max:500',
    ]);


    try {
      DB::transaction(function () use ($validated, $inventaire) {
        foreach ($validated['lignes'] as $l) {
          $this->inventaireService->saisirLigne(
            $inventaire,
            $l['ligne_id'],
            $l['quantite_physique'],
            $l['note'] ?? null
          );
        }
      });
    } catch (\App\Exceptions\VenteException $e) {
      return back()->withErrors(['lignes' => $e->getMessage()]);
    }

    return back()->with('success', count($validated['lignes']) . ' ligne(s) enregistrée(s).');
  }

  /* ============================================================
       VALIDER
       ============================================================ */
  public function valider(Inventaire $inventaire)
  {
    try {
      $this->inventaireService->valider($inventaire);
    } catch (\App\Exceptions\VenteException $e) {
      return back()->withErrors(['statut' => $e->getMessage()]);
    }

    return back()->with('success', 'Inventaire validé. Stock ajusté.');
  }

  /* ============================================================
       ANNULER
       ============================================================ */
  public function annuler(Request $request, Inventaire $inventaire)
  {
    $validated = $request->validate([
      'motif' => 'required|string|min:5|max:500',
    ]);

    try {
      $this->inventaireService->annuler($inventaire, $validated['motif']);
    } catch (\App\Exceptions\VenteException $e) {
      return back()->withErrors(['motif' => $e->getMessage()]);
    }

    return back()->with('success', 'Inventaire annulé.');
  }
}
