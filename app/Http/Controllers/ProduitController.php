<?php

namespace App\Http\Controllers;

use App\Models\Categorie;
use App\Models\MouvementStock;
use App\Models\Produit;
use App\Models\Stock;
use App\Models\Unite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ProduitController extends Controller
{


  public function index(Request $request)
  {
    $query = Produit::query()
      ->with(['stock', 'categorie:id,nom', 'unite:id,nom']);

    /* ---------- Recherche ---------- */
    if ($request->filled('search')) {
      $query->recherche($request->search);
    }

    /* ---------- Filtre catégorie ---------- */
    if ($request->filled('categorie_id')) {
      $query->where('categorie_id', $request->integer('categorie_id'));
    }

    /* ---------- Filtre unité ---------- */
    if ($request->filled('unite_id')) {
      $query->where('unite_id', $request->integer('unite_id'));
    }

    /* ---------- Filtre statut (actif) ---------- */
    if ($request->filled('actif')) {
      $query->where('actif', $request->boolean('actif'));
    }

    /* ---------- Tri ---------- */
    $allowedSorts = [
      'id',
      'nom',
      'reference',
      'prix_achat',
      'prix_vente_detail',
      'prix_vente_gros',
      'created_at',
    ];

    $sort = in_array($request->sort, $allowedSorts, true)
      ? $request->sort
      : 'id';

    $direction = $request->direction === 'asc' ? 'asc' : 'desc';

    $perPage = $request->integer('per_page', 10);
    $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

    $produits = $query
      ->orderBy($sort, $direction)
      ->paginate($perPage)
      ->withQueryString();

    /* ---------- Données pour les selects ---------- */
    $categories = Categorie::query()
      ->orderBy('nom')
      ->get(['id', 'nom']);

    $unites = Unite::query()
      ->orderBy('nom')
      ->get(['id', 'nom']);

    return Inertia::render('produits/Index', [
      'produits'   => $produits,
      'categories' => $categories,
      'unites'     => $unites,
      'filters'    => [
        'search'       => $request->search,
        'categorie_id' => $request->categorie_id,
        'unite_id'     => $request->unite_id,
        'actif'        => $request->actif,
        'sort'         => $sort,
        'direction'    => $direction,
        'per_page'     => $perPage,
      ],
    ]);
  }

  public function create()
  {

    $categories = Categorie::where('actif', true)
      ->orderBy('nom')
      ->get(['id', 'nom']);


    $unites = Unite::where('actif', true)
      ->orderBy('nom')
      ->get(['id', 'nom']);

    return Inertia::render('produits/Create', [
      'categories' => $categories,
      'unites' => $unites,
    ]);
  }

  public function edit(Produit $produit)
  {
    return Inertia::render('produits/Edit', [
      'produit' => $produit,
      'categories' => Categorie::where('actif', true)->orderBy('nom')->get(['id', 'nom']),
      'unites' => Unite::where('actif', true)->orderBy('nom')->get(['id', 'nom']),
    ]);
  }

  public function store(Request $request)
  {
    $validated = $request->validate([
      'nom'               => 'required|string|max:255',
      'code_barre'        => 'nullable|string|unique:produits,code_barre',
      // 'categorie'         => 'nullable|string',
      'categorie_id'      => 'nullable|exists:categories,id',
      'unite_id'          => 'nullable|exists:unites,id',
      'image'             => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048', // ← 2 Mo max
      'prix_achat'        => 'required|numeric|min:0',
      'prix_vente_detail' => 'required|numeric|min:0',
      'prix_vente_gros'   => 'nullable|numeric|min:0',
      'seuil_gros'        => 'required|integer|min:1',
      'seuil_alerte'      => 'required|integer|min:0',
      'unite'             => 'required|string',
    ]);

    $validated['categorie'] = Categorie::find($validated['categorie_id'])?->nom;
    $validated['unite'] = Unite::find($validated['unite_id'])?->nom;

    $imagePath = null;
    if ($request->hasFile('image')) {
      $imagePath = $request->file('image')->store('produits', 'public');
    }

    $produit = Produit::create([
      ...$validated,
      'image_path' => $imagePath,
      'uuid'       => (string) Str::uuid(),
    ]);

    Stock::create(['produit_id' => $produit->id, 'quantite' => 0]);

    return redirect()->route('produits.index')->with('success', 'Produit créé.');
  }

  public function update(Request $request, Produit $produit)
  {
    $validated = $request->validate([
      'nom'               => ['required', 'string', 'max:255'],
      'code_barre'        => [
        'nullable',
        'string',
        'max:100',
        Rule::unique('produits', 'code_barre')->ignore($produit->id),
      ],
      'categorie_id'      => ['nullable', 'exists:categories,id'],
      'unite_id'          => ['nullable', 'exists:unites,id'],
      'prix_achat'        => ['required', 'numeric', 'min:0'],
      'prix_vente_detail' => ['required', 'numeric', 'min:0'],
      'prix_vente_gros'   => ['nullable', 'numeric', 'min:0'],
      'seuil_gros'        => ['required', 'integer', 'min:1'],
      'seuil_alerte'      => ['required', 'integer', 'min:0'],
      'actif'             => ['boolean'],
      'image'             => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
    ]);


    $validated['categorie'] = Categorie::find($validated['categorie_id'])?->nom;
    $validated['unite'] = Unite::find($validated['unite_id'])?->nom;

    if ($request->hasFile('image')) {
      // Supprimer l'ancienne image
      if ($produit->image_path) {
        Storage::disk('public')->delete($produit->image_path);
      }
      $validated['image_path'] = $request->file('image')->store('produits', 'public');
    }

    $produit->update($validated);

    return redirect()->route('produits.index')->with('success', 'Produit modifié.');
  }


  public function destroy(Produit $produit)
  {
    // Supprimer l'image associée si elle existe
    if ($produit->image_path) {
      Storage::disk('public')->delete($produit->image_path);
    }

    $produit->delete();

    return redirect()->route('produits.index')->with('success', 'Produit supprimé.');
  }

  public function show(Request $request, Produit $produit)
  {
    $request->validate([
      'type'       => 'nullable|in:entree,sortie,vente,retour,ajustement,ajustement_positif',
      'date_debut' => 'nullable|date_format:Y-m-d',
      'date_fin'   => 'nullable|date_format:Y-m-d',
      'per_page'   => 'nullable|integer|in:10,25,50,100',
    ]);

    $produit->load(['categorie:id,nom', 'stock']);

    $stock = $produit->stock;

    // Mouvements filtrés
    $query = MouvementStock::where('produit_id', $produit->id)
      ->with(['user:id,name', 'vente:id,numero_recu']);

    if ($request->filled('type')) {
      $query->where('type', $request->input('type'));
    }
    if ($request->filled('date_debut')) {
      $query->whereDate('created_at', '>=', $request->input('date_debut'));
    }
    if ($request->filled('date_fin')) {
      $query->whereDate('created_at', '<=', $request->input('date_fin'));
    }

    $mouvements = $query
      ->latest('created_at')
      ->paginate($request->integer('per_page', 25))
      ->withQueryString()
      ->through(fn(MouvementStock $m) => [
        'id'             => $m->id,
        'reference'      => $m->reference,
        'type'           => $m->type,
        'sens'           => $m->sens,
        'est_entree'     => $m->est_entree,
        'quantite'       => (int) $m->quantite,
        'quantite_avant' => (int) $m->quantite_avant,
        'quantite_apres' => (int) $m->quantite_apres,
        'motif'          => $m->motif,
        'is_synced'      => (bool) $m->is_synced,
        'created_at'     => $m->created_at?->toIso8601String(),
        'user'           => $m->user?->only(['id', 'name']),
        'source_type'    => $m->source_type,
        'source_libelle' => $m->source_libelle,
        'source_reference' => $m->source_reference,
        'source_url'     => $m->source_url,
      ]);

    $totalEntrees = MouvementStock::where('produit_id', $produit->id)->entrees()->sum('quantite');
    $totalSorties = MouvementStock::where('produit_id', $produit->id)->sorties()->sum('quantite');

    $dernierMouvement = MouvementStock::where('produit_id', $produit->id)
      ->latest('created_at')
      ->first();

    $quantite = (int) ($stock?->quantite ?? 0);
    $seuil = (int) ($produit->seuil_alerte ?? 0);

    return Inertia::render('produits/Show', [
      'produit' => [
        'id'              => $produit->id,
        'nom'             => $produit->nom,
        'reference'       => $produit->reference,
        'description'     => $produit->description,
        'image'           => $produit->image_url ?? null,
        'prix_achat'      => (float) $produit->prix_achat,
        'prix_vente_detail' => (float) $produit->prix_vente_detail,
        'prix_vente_gros' => (float) $produit->prix_vente_gros,
        'seuil_alerte'    => $seuil,
        'categorie'       => $produit->categorie?->only(['id', 'nom']),
      ],
      'stock' => [
        'id'           => $stock?->id,
        'quantite'     => $quantite,
        'epuise'       => $quantite <= 0,
        'est_faible'   => $quantite > 0 && $seuil > 0 && $quantite <= $seuil,
        'valeur_achat' => (float) ($quantite * $produit->prix_achat),
        'valeur_detail' => (float) ($quantite * $produit->prix_vente_detail),
        'valeur_gros'  => (float) ($quantite * $produit->prix_vente_gros),
      ],
      'kpis' => [
        'total_entrees'   => (int) $totalEntrees,
        'total_sorties'   => (int) $totalSorties,
        'dernier_mouvement' => $dernierMouvement ? [
          'type'       => $dernierMouvement->type,
          'quantite'   => (int) $dernierMouvement->quantite,
          'est_entree' => $dernierMouvement->est_entree,
          'created_at' => $dernierMouvement->created_at?->toIso8601String(),
        ] : null,
      ],
      'mouvements' => $mouvements,
      'filters'    => [
        'type'       => $request->type,
        'date_debut' => $request->date_debut,
        'date_fin'   => $request->date_fin,
        'per_page'   => $request->integer('per_page', 25),
      ],
    ]);
  }
}
