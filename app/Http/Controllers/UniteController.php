<?php

namespace App\Http\Controllers;

use App\Models\Unite;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class UniteController extends Controller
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

    $query = Unite::query();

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

    $unites = $query
      ->orderBy($sort, $direction)
      ->paginate($request->integer('per_page', 25), ['*'], 'page', $page)
      ->withQueryString()
      ->through(fn(Unite $u) => [
        'id'           => $u->id,
        'nom'          => $u->nom,
        'reference'    => $u->reference,
        'description'  => $u->description,
        'actif'        => (bool) $u->actif,
        'created_at'   => $u->created_at?->toIso8601String(),
      ]);

    return Inertia::render('unites/Index', [
      'unites' => $unites,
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

    Unite::create($validatedData);


    return back()->with('success', 'Unité créée avec succès.');
  }

  /**
   * Update the specified resource in storage.
   */
  public function update(Request $request, Unite $unite)
  {
    // validation des données
    $validatedData = $request->validate([
      'nom' => 'required|string|max:255',
      'reference' => 'nullable|string|max:255',
      'description' => 'nullable|string',
      'actif' => 'nullable|boolean',
    ]);

    $unite->update($validatedData);

    return back()->with('success', 'Unité mise à jour avec succès.');
  }

  /**
   * Remove the specified resource from storage.
   */
  public function destroy(Unite $unite)
  {
    $unite->delete();

    return Inertia::render('unites/Index', [
      'message' => 'Unité supprimée avec succès.',
    ]);
  }
}
