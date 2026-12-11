<?php

namespace App\Http\Controllers;

use App\Models\MouvementStock;
use App\Models\Produit;
use App\Models\Stock;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class StockController extends Controller
{

  public function __construct(
    protected StockService $stockService
  ) {}

  public function index(Request $request)
  {
    $request->validate([
      'search'      => 'nullable|string|max:100',
      'etat'        => 'nullable|in:epuise,faible,normal',
      'categorie_id' => 'nullable|integer|exists:categories,id',
      'unite_id'    => 'nullable|integer|exists:unites,id',
      'tri'         => 'nullable|in:nom,quantite_asc,quantite_desc',
      'per_page'    => 'nullable|integer|in:10,25,50,100',
    ]);

    $query = Stock::query()
      ->with([
        'produit:id,nom,reference,prix_achat,prix_vente_detail,prix_vente_gros,categorie_id,seuil_alerte,unite_id',
        'produit.categorie:id,nom',
        'produit.unite:id,nom'
      ]);

    // --- Recherche
    if ($request->filled('search')) {
      $search = $request->input('search');
      $query->whereHas('produit', function ($q) use ($search) {
        $q->where('nom', 'like', "%{$search}%")
          ->orWhere('reference', 'like', "%{$search}%");
      });
    }

    // --- Filtre catégorie
    if ($request->filled('categorie_id')) {
      $query->whereHas(
        'produit',
        fn($q) =>
        $q->where('categorie_id', $request->input('categorie_id'))
      );
    }

    // --- Filtre unité
    if ($request->filled('unite_id')) {
      $query->whereHas(
        'produit',
        fn($q) =>
        $q->where('unite_id', $request->input('unite_id'))
      );
    }

    // --- Filtre état
    if ($request->filled('etat')) {
      match ($request->input('etat')) {
        'epuise' => $query->where('quantite', '<=', 0),
        'faible' => $query->whereColumn('quantite', '<=', 'produits.seuil_alerte')
          ->where('quantite', '>', 0)
          ->whereHas('produit'),
        'normal' => $query->whereColumn('quantite', '>', 'produits.seuil_alerte')
          ->whereHas('produit'),
      };
    }

    // --- Jointure pour tri par nom de produit
    $query->leftJoin('produits', 'stocks.produit_id', '=', 'produits.id')
      ->select('stocks.*', 'produits.nom as produit_nom');

    // --- Tri
    match ($request->input('tri', 'nom')) {
      'quantite_asc'  => $query->orderBy('stocks.quantite'),
      'quantite_desc' => $query->orderByDesc('stocks.quantite'),
      default         => $query->orderBy('produits.nom'),
    };

    $stocks = $query
      ->paginate($request->integer('per_page', 25))
      ->withQueryString()
      ->through(fn(Stock $s) => [
        'id'             => $s->id,
        'produit_id'     => $s->produit_id,
        'quantite'       => (int) $s->quantite,
        'epuise'         => $s->epuise,
        'seuil_alerte'   => (int) ($s->produit?->seuil_alerte ?? 0),
        'est_faible'     => $s->quantite > 0
          && $s->produit
          && $s->quantite <= $s->produit->seuil_alerte,
        'valeur_stock'   => (float) ($s->quantite * ($s->produit?->prix_achat ?? 0)),
        'produit'        => $s->produit?->only([
          'id',
          'nom',
          'reference',
          'prix_achat',
          'prix_vente_detail',
          'prix_vente_gros',
        ]),
        'categorie'      => $s->produit?->categorie?->only(['id', 'nom']),
        'unite'      => $s->produit?->unite?->only(['id', 'nom']),

      ]);

    // --- Statistiques globales (indépendantes de la pagination)
    $stats = [
      'total_produits'   => Stock::count(),
      'total_quantite'   => (int) Stock::sum('quantite'),
      'nb_epuises'       => Stock::where('quantite', '<=', 0)->count(),
      'nb_faibles'       => Stock::whereHas(
        'produit',
        fn($q) =>
        $q->whereColumn('stocks.quantite', '<=', 'produits.seuil_alerte')
      )->where('quantite', '>', 0)->count(),
      'valeur_totale'    => (float) DB::table('stocks')
        ->join('produits', 'stocks.produit_id', '=', 'produits.id')
        ->sum(DB::raw('stocks.quantite * produits.prix_achat')),
    ];

    return Inertia::render('stocks/Index', [
      'stocks'     => $stocks,
      'stats'      => $stats,
      'categories' => \App\Models\Categorie::select('id', 'nom')->orderBy('nom')->get(),
      'unites' => \App\Models\Unite::select('id', 'nom')->orderBy('nom')->get(),
      'filters'    => [
        'search'       => $request->search,
        'etat'         => $request->etat,
        'categorie_id' => $request->categorie_id,
        'unite_id'     => $request->unite_id,
        'tri'          => $request->input('tri', 'nom'),
        'per_page'     => $request->integer('per_page', 25),
      ],
    ]);
  }

  public function show(Request $request, Produit $produit)
  {
    $request->validate([
      'type'       => 'nullable|in:entree,sortie,vente,retour,ajustement,ajustement_positif',
      'date_debut' => 'nullable|date_format:Y-m-d',
      'date_fin'   => 'nullable|date_format:Y-m-d',
      'per_page'   => 'nullable|integer|in:10,25,50,100',
    ]);

    // --- Chargement du produit + stock + relations
    $produit->load([
      'categorie:id,nom',
      'unite:id,nom',
      'stock',
    ]);

    $stock = $produit->stock;

    // --- Requête des mouvements
    $query = MouvementStock::query()
      ->where('produit_id', $produit->id)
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

    // --- KPIs (sur toute la vie du produit, hors filtre)
    $totalEntrees = MouvementStock::where('produit_id', $produit->id)
      ->entrees()
      ->sum('quantite');

    $totalSorties = MouvementStock::where('produit_id', $produit->id)
      ->sorties()
      ->sum('quantite');

    $dernierMouvement = MouvementStock::where('produit_id', $produit->id)
      ->latest('created_at')
      ->first();

    $quantite = (int) ($stock?->quantite ?? 0);
    $seuil = (int) ($produit->seuil_alerte ?? 0);

    return Inertia::render('stocks/Show', [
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

  public function ajuster(Request $request, Produit $produit)
  {
    $request->validate([
      'quantite' => 'required|integer|min:1',
      'sens'     => 'required|in:ajouter,retirer',
      'motif'    => 'required|string|max:255', // ← obligatoire pour un ajustement manuel
    ]);

    $stock = $produit->stock()->firstOrCreate(
      ['produit_id' => $produit->id],
      ['quantite' => 0]
    );

    $nouvelleQuantite = $request->input('sens') === 'ajouter'
      ? $stock->quantite + (int) $request->input('quantite')
      : $stock->quantite - (int) $request->input('quantite');

    if ($nouvelleQuantite < 0) {
      return back()->withErrors([
        'quantite' => 'La quantité à retirer dépasse le stock disponible.',
      ]);
    }

    try {
      $this->stockService->ajuster(
        $produit,
        $nouvelleQuantite,
        $request->input('motif'),
        null // ← pas d'inventaire : ajustement manuel
      );
    } catch (\InvalidArgumentException $e) {
      return back()->withErrors(['quantite' => $e->getMessage()]);
    }

    return back()->with('success', 'Stock ajusté avec succès.');
  }
}
