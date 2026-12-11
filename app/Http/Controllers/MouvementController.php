<?php

namespace App\Http\Controllers;

use App\Models\MouvementStock;
use Illuminate\Http\Request;
use Inertia\Inertia;

class MouvementController extends Controller
{
  public function index(Request $request)
  {
    $request->validate([
      'search'     => 'nullable|string|max:100',
      'type'       => 'nullable|in:entree,sortie,vente,retour,ajustement,ajustement_positif',
      'source'     => 'nullable|in:vente,commande_fournisseur,inventaire,manuel',
      'produit_id' => 'nullable|integer|exists:produits,id',
      'user_id'    => 'nullable|integer|exists:users,id',
      'is_synced'  => 'nullable|boolean',
      'date_debut' => 'nullable|date_format:Y-m-d',
      'date_fin'   => 'nullable|date_format:Y-m-d',
      'per_page'   => 'nullable|integer|in:10,25,50,100',
    ]);

    $query = MouvementStock::query()
      ->with([
        'produit:id,nom,reference',
        'user:id,name',
        'vente:id,numero_recu',
        'commandeFournisseur:id,numero_commande',
        'inventaire:id,reference',
      ]);

    // --- Filtres généraux
    if ($request->filled('search')) {
      $query->where('reference', 'like', '%' . $request->input('search') . '%');
    }
    if ($request->filled('type')) {
      $query->where('type', $request->input('type'));
    }
    if ($request->filled('produit_id')) {
      $query->where('produit_id', $request->input('produit_id'));
    }
    if ($request->filled('user_id')) {
      $query->where('user_id', $request->input('user_id'));
    }
    if ($request->filled('is_synced')) {
      $query->where('is_synced', $request->boolean('is_synced'));
    }
    if ($request->filled('date_debut')) {
      $query->whereDate('created_at', '>=', $request->input('date_debut'));
    }
    if ($request->filled('date_fin')) {
      $query->whereDate('created_at', '<=', $request->input('date_fin'));
    }

    // --- Filtre par source (polymorphe manuel)
    if ($request->filled('source')) {
      match ($request->input('source')) {
        'vente'                => $query->whereNotNull('vente_id'),
        'commande_fournisseur' => $query->whereNotNull('commande_fournisseur_id'),
        'inventaire'           => $query->whereNotNull('inventaire_id'),
        'manuel'               => $query
          ->whereNull('vente_id')
          ->whereNull('commande_fournisseur_id')
          ->whereNull('inventaire_id'),
      };
    }

    $mouvements = $query
      ->latest('created_at')
      ->paginate($request->integer('per_page', 25))
      ->withQueryString()
        ->through(fn (MouvementStock $m) => [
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
        'produit'        => $m->produit?->only(['id', 'nom', 'reference']),
        'user'           => $m->user?->only(['id', 'name']),
        'source_type'    => $m->source_type,
        'source_libelle' => $m->source_libelle,
        'source_reference' => $m->source_reference,
        'source_url'     => $m->source_url,
    ]);

    $produits = \App\Models\Produit::query()
      ->actif()
      ->orderBy('nom')
      ->get(['id', 'nom', 'reference']);

    return Inertia::render('mouvements-stock/Index', [
      'mouvements' => $mouvements,
      'produits'   => $produits,
      'filters'    => [
        'search'     => $request->search,
        'type'       => $request->type,
        'source'     => $request->source,
        'produit_id' => $request->produit_id,
        'user_id'    => $request->user_id,
        'is_synced'  => $request->is_synced,
        'date_debut' => $request->date_debut,
        'date_fin'   => $request->date_fin,
        'per_page'   => $request->integer('per_page', 25),
      ],
    ]);
  }
}
