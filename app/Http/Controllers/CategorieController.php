<?php

namespace App\Http\Controllers;

use App\Models\Categorie;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CategorieController extends Controller
{

  public function index(Request $request)
  {
    $allowedSorts = ['id', 'nom',  'created_at'];

    $request->validate([
      'per_page'  => 'nullable|integer|in:10,25,50,100',
      'sort'      => ['nullable', Rule::in($allowedSorts)],
      'direction' => 'nullable|in:asc,desc',
      'search'    => 'nullable|string|max:255',
    ]);

    $query = Categorie::query();

    // -----------------------------------------------------------
    // Recherche (nom + téléphone via le scope du modèle)
    // -----------------------------------------------------------
    if ($request->filled('search')) {
      $query->recherche($request->input('search'));
    }

    // -----------------------------------------------------------
    // Tri
    // -----------------------------------------------------------
    $sort      = in_array($request->sort, $allowedSorts, true) ? $request->sort : 'created_at';
    $direction = $request->direction === 'asc' ? 'asc' : 'desc';

    // -----------------------------------------------------------
    // Pagination (page 1 si filtres appliqués)
    // -----------------------------------------------------------
    $page = $request->hasAny(['search'])
      ? 1
      : $request->integer('page', 1);

    $categories = $query
      ->orderBy($sort, $direction)
      ->paginate($request->integer('per_page', 25), ['*'], 'page', $page)
      ->withQueryString()
      ->through(fn(Categorie $c) => [
        'id'           => $c->id,
        'nom'          => $c->nom,
        'reference'    => $c->reference,
        'description'  => $c->description,
        'actif'        => (bool) $c->actif,
        'created_at'   => $c->created_at?->toIso8601String(),
      ]);

    return Inertia::render('categories/Index', [
      'categories' => $categories,
      'filters' => [
        'search'      => $request->search,
        'sort'        => $sort,
        'direction'   => $direction,
        'per_page'    => $request->integer('per_page', 25),
      ],
    ]);
  }


  /**
   * Store a newly created resource in storage.
   */
  public function store(Request $request)
  {
    // validation des données
    $validatedData = $request->validate([
      'nom' => 'required|string|max:255',
      'reference' => 'nullable|string|max:255',
      'description' => 'nullable|string',
      'actif' => 'nullable|boolean',
    ]);

    Categorie::create($validatedData);


    return back()->with('success', 'Catégorie créée avec succès.');
  }

  /**
   * Update the specified resource in storage.
   */
  public function update(Request $request, Categorie $categorie)
  {
    // validation des données
    $validatedData = $request->validate([
      'nom' => 'required|string|max:255',
      'reference' => 'nullable|string|max:255',
      'description' => 'nullable|string',
      'actif' => 'nullable|boolean',
    ]);

    $categorie->update($validatedData);

    return back()->with('success', 'Catégorie mise à jour avec succès.');
  }

  /**
   * Remove the specified resource from storage.
   */
  public function destroy(Categorie $categorie)
  {
    $categorie->delete();

    return Inertia::render('categories/Index', [
      'message' => 'Catégorie supprimée avec succès.',
    ]);
  }
}
