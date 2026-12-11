<?php

namespace App\Http\Controllers;

use App\Models\Categorie;
use App\Models\MouvementStock;
use App\Models\Produit;
use App\Models\Unite;
use App\Services\ExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class RapportStockController extends Controller
{
  public function index(Request $request)
  {
    $request->validate([
      'date_debut' => 'nullable|date_format:Y-m-d',
      'date_fin'   => 'nullable|date_format:Y-m-d',
      'categorie'  => 'nullable|string|max:100',
    ]);

    $dateDebut = $request->input('date_debut', now()->subDays(30)->toDateString());
    $dateFin   = $request->input('date_fin', now()->toDateString());

    if ($dateDebut > $dateFin) {
      [$dateDebut, $dateFin] = [$dateFin, $dateDebut];
    }

    $debut = Carbon::parse($dateDebut)->startOfDay();
    $fin   = Carbon::parse($dateFin)->endOfDay();

    // Filtre catégorie (nom) → id
    $categorieId = null;
    if ($request->filled('categorie')) {
      $categorieId = Categorie::where('nom', $request->input('categorie'))->value('id');
    }

    // ============================================================
    // 1. VALEUR GLOBALE DU STOCK
    // ============================================================
    $valeurStock = Produit::query()
      ->join('stocks', 'produits.id', '=', 'stocks.produit_id')
      ->where('produits.actif', true)
      ->when($categorieId, fn($q) => $q->where('produits.categorie_id', $categorieId))
      ->selectRaw('
                COUNT(produits.id) as nb_produits,
                COALESCE(SUM(stocks.quantite), 0) as quantite_totale,
                COALESCE(SUM(stocks.quantite * produits.prix_achat), 0) as valeur_achat,
                COALESCE(SUM(stocks.quantite * produits.prix_vente_detail), 0) as valeur_vente_potentielle
            ')
      ->first();

    // ============================================================
    // 2. PRODUITS EN ALERTE
    // ============================================================
    $produitsEnAlerte = Produit::query()
      ->join('stocks', 'produits.id', '=', 'stocks.produit_id')
      ->leftJoin('categories', 'produits.categorie_id', '=', 'categories.id')
      ->leftJoin('unites', 'produits.unite_id', '=', 'unites.id')          // ← ajout
      ->where('produits.actif', true)
      ->whereColumn('stocks.quantite', '<=', 'produits.seuil_alerte')
      ->when($categorieId, fn($q) => $q->where('produits.categorie_id', $categorieId))
      ->select([
        'produits.id',
        'produits.nom',
        'categories.nom AS categorie_nom',                              // ← ajout
        'unites.nom AS unite_nom',                                       // ← ajout
        'produits.seuil_alerte',
        'stocks.quantite',
        'produits.prix_achat',
      ])
      ->orderBy('stocks.quantite')
      ->get()
      ->map(fn($p) => [
        'id'           => $p->id,
        'nom'          => $p->nom,
        'categorie'    => $p->categorie_nom,
        'unite'        => $p->unite_symbole ?? $p->unite_nom ?? '—',     // ← fallback
        'seuil_alerte' => (int) $p->seuil_alerte,
        'quantite'     => (int) $p->quantite,
        'manque'       => max(0, (int) $p->seuil_alerte - (int) $p->quantite),
        'prix_achat'   => (float) $p->prix_achat,
      ]);

    // ============================================================
    // 3. MOUVEMENTS SUR LA PÉRIODE
    // ============================================================
    $mouvements = MouvementStock::query()
      ->whereBetween('created_at', [$debut, $fin])
      ->when($categorieId, fn($q) => $q->whereHas(
        'produit',
        fn($p) => $p->where('categorie_id', $categorieId)
      ))
      ->selectRaw('
                type,
                COUNT(*) as nb_mouvements,
                SUM(quantite) as quantite_totale
            ')
      ->groupBy('type')
      ->get()
      ->map(fn($m) => [
        'type'     => $m->type,
        'nb'       => (int) $m->nb_mouvements,
        'quantite' => (int) $m->quantite_totale,
      ]);

    // ============================================================
    // 4. ENTREES vs SORTIES (par jour)
    // ============================================================
    $flux = MouvementStock::query()
      ->whereBetween('created_at', [$debut, $fin])
      ->when($categorieId, fn($q) => $q->whereHas(
        'produit',
        fn($p) => $p->where('categorie_id', $categorieId)
      ))
      ->selectRaw("
                DATE(created_at) as jour,
                SUM(CASE WHEN type IN ('entree', 'retour', 'ajustement_positif') THEN quantite ELSE 0 END) as entrees,
                SUM(CASE WHEN type IN ('sortie', 'vente', 'ajustement') THEN quantite ELSE 0 END) as sorties
            ")
      ->groupBy('jour')
      ->orderBy('jour')
      ->get()
      ->map(fn($f) => [
        'jour'    => $f->jour,
        'entrees' => (int) $f->entrees,
        'sorties' => (int) $f->sorties,
      ]);

    // ============================================================
    // 5. TOP PRODUITS LES PLUS VENDUS
    // ============================================================
    $topVentes = MouvementStock::query()
      ->join('produits', 'mouvement_stocks.produit_id', '=', 'produits.id')
      ->leftJoin('unites', 'produits.unite_id', '=', 'unites.id')          // ← ajout
      ->where('mouvement_stocks.type', 'vente')
      ->whereBetween('mouvement_stocks.created_at', [$debut, $fin])
      ->when($categorieId, fn($q) => $q->where('produits.categorie_id', $categorieId))
      ->selectRaw('
                produits.id,
                produits.nom,
                COALESCE(unites.nom) AS unite,
                SUM(mouvement_stocks.quantite) as quantite_sortie
            ')
      ->groupBy('produits.id', 'produits.nom', 'unites.nom')
      ->orderByDesc('quantite_sortie')
      ->limit(10)
      ->get()
      ->map(fn($p) => [
        'id'              => $p->id,
        'nom'             => $p->nom,
        'unite'           => $p->unite ?? '—',
        'quantite_sortie' => (int) $p->quantite_sortie,
      ]);

    // ============================================================
    // 6. PRODUITS DORMANTS
    // ============================================================
    $produitsDormants = Produit::query()
      ->join('stocks', 'produits.id', '=', 'stocks.produit_id')
      ->leftJoin('categories', 'produits.categorie_id', '=', 'categories.id')
      ->leftJoin('unites', 'produits.unite_id', '=', 'unites.id')          // ← ajout
      ->where('produits.actif', true)
      ->where('stocks.quantite', '>', 0)
      ->when($categorieId, fn($q) => $q->where('produits.categorie_id', $categorieId))
      ->whereDoesntHave('mouvements', function ($q) use ($debut, $fin) {
        $q->whereBetween('created_at', [$debut, $fin]);
      })
      ->select([
        'produits.id',
        'produits.nom',
        'categories.nom AS categorie_nom',                              // ← ajout
        'unites.nom AS unite_nom',                                       // ← ajout
        'stocks.quantite',
        'produits.prix_achat',
      ])
      ->orderByDesc('stocks.quantite')
      ->limit(20)
      ->get()
      ->map(fn($p) => [
        'id'        => $p->id,
        'nom'       => $p->nom,
        'categorie' => $p->categorie_nom,
        'unite'     => $p->unite_symbole ?? $p->unite_nom ?? '—',
        'quantite'  => (int) $p->quantite,
        'valeur'    => (float) $p->quantite * (float) $p->prix_achat,
      ]);

    // ============================================================
    // 7. LISTE DES CATÉGORIES (id => nom)
    // ============================================================
    $categories = Categorie::orderBy('nom')->pluck('nom', 'id');

    return Inertia::render('rapports/Stock', [
      'valeurStock' => [
        'nb_produits'              => (int) $valeurStock->nb_produits,
        'quantite_totale'          => (int) $valeurStock->quantite_totale,
        'valeur_achat'             => (float) $valeurStock->valeur_achat,
        'valeur_vente_potentielle' => (float) $valeurStock->valeur_vente_potentielle,
        'marge_potentielle'        => (float) $valeurStock->valeur_vente_potentielle - (float) $valeurStock->valeur_achat,
      ],
      'produitsEnAlerte' => $produitsEnAlerte,
      'mouvements'       => $mouvements,
      'flux'             => $flux,
      'topVentes'        => $topVentes,
      'produitsDormants' => $produitsDormants,
      'categories'       => $categories,
      'filters'          => [
        'date_debut' => $dateDebut,
        'date_fin'   => $dateFin,
        'categorie'  => $request->categorie,
      ],
    ]);
  }

  public function export(Request $request, ExportService $export)
  {
    $validated = $request->validate([
      'date_debut' => 'nullable|date_format:Y-m-d',
      'date_fin'   => 'nullable|date_format:Y-m-d|after_or_equal:date_debut',
      'format'     => 'nullable|in:csv,xlsx',
    ], [
      'date_fin.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.',
    ]);

    // Période (par défaut : 30 derniers jours)
    $dateDebut = $validated['date_debut'] ?? now()->subDays(30)->toDateString();
    $dateFin   = $validated['date_fin']   ?? now()->toDateString();

    // (Optionnel) Si un filtrage par période est prévu sur les mouvements de stock,
    // utilisez $debut / $fin. Sinon, supprimez-les pour éviter du code mort.
    $debut = \Carbon\Carbon::parse($dateDebut)->startOfDay();
    $fin   = \Carbon\Carbon::parse($dateFin)->endOfDay();

    $produits = \App\Models\Produit::query()
      ->with([
        'stock',
        'categorie:id,nom',
        'unite:id,symbole,nom',
      ])
      ->where('actif', true)
      ->orderBy('nom')
      ->get();

    $entetes = [
      'Produit',
      'Catégorie',
      'Unité',
      'Stock actuel',
      'Seuil alerte',
      'Prix achat',
      'Prix vente',
      'Valeur achat',
      'En alerte',
    ];

    $lignes = $produits->map(function ($p) {
      $qte         = (int) ($p->stock?->quantite ?? 0);
      $seuil       = $p->seuil_alerte !== null ? (int) $p->seuil_alerte : null;
      $enAlerte    = $seuil !== null && $qte <= $seuil ? 'OUI' : 'NON';

      return [
        $p->nom,
        $p->categorie?->nom ?? '—',
        $p->unite?->symbole ?? $p->unite?->nom ?? '—',
        $qte,
        $seuil ?? '—',
        (float) $p->prix_achat,
        (float) $p->prix_vente_detail,
        $qte * (float) $p->prix_achat,
        $enAlerte,
      ];
    })->toArray();

    $format     = $validated['format'] ?? 'xlsx';
    $nomFichier = "rapport-stock-{$dateDebut}_{$dateFin}";

    return $export->exporter($nomFichier, $entetes, $lignes, $format, [
      'titre' => 'Rapport de stock',
      'meta'  => [
        'Période'     => "{$dateDebut} → {$dateFin}",
        'Généré le'   => now()->format('d/m/Y H:i'),
        'Nb produits' => $produits->count(),
      ],
    ]);
  }
}
