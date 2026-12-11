<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ClientController extends Controller
{
  /**
   * Display a listing of the resource.
   */
  public function index(Request $request)
  {
    $allowedSorts = ['id', 'nom', 'solde_actuel', 'created_at'];

    $request->validate([
      'per_page'  => 'nullable|integer|in:10,25,50,100',
      'sort'      => ['nullable', Rule::in($allowedSorts)],
      'direction' => 'nullable|in:asc,desc',
      'search'    => 'nullable|string|max:255',
      'type_client' => 'nullable|in:gros,detail',
      'avec_dette'  => 'nullable|boolean',
    ]);

    $query = Client::query();

    // -----------------------------------------------------------
    // Recherche (nom + téléphone via le scope du modèle)
    // -----------------------------------------------------------
    if ($request->filled('search')) {
      $query->recherche($request->input('search'));
    }

    // -----------------------------------------------------------
    // Filtres optionnels
    // -----------------------------------------------------------
    if ($request->filled('type_client')) {
      $query->where('type_client', $request->input('type_client'));
    }

    if ($request->boolean('avec_dette')) {
      $query->avecDette();
    }

    // -----------------------------------------------------------
    // Tri
    // -----------------------------------------------------------
    $sort      = in_array($request->sort, $allowedSorts, true) ? $request->sort : 'created_at';
    $direction = $request->direction === 'asc' ? 'asc' : 'desc';

    // -----------------------------------------------------------
    // Pagination (page 1 si filtres appliqués)
    // -----------------------------------------------------------
    $page = $request->hasAny(['search', 'type_client', 'avec_dette'])
      ? 1
      : $request->integer('page', 1);

    $clients = $query
      ->orderBy($sort, $direction)
      ->paginate($request->integer('per_page', 25), ['*'], 'page', $page)
      ->withQueryString()
      ->through(fn(Client $c) => [
        'id'           => $c->id,
        'uuid'         => $c->uuid,
        'nom'          => $c->nom,
        'telephone'    => $c->telephone,
        'adresse'      => $c->adresse,
        'type_client'  => $c->type_client,
        'solde_actuel' => (float) $c->solde_actuel,
        'a_dette'      => $c->a_dette,
        'est_grossiste' => $c->est_grossiste,
        'is_synced'    => (bool) $c->is_synced,
        'created_at'   => $c->created_at?->toIso8601String(),
      ]);

    return Inertia::render('clients/Index', [
      'clients' => $clients,
      'filters' => [
        'search'      => $request->search,
        'type_client' => $request->type_client,
        'avec_dette'  => $request->boolean('avec_dette'),
        'sort'        => $sort,
        'direction'   => $direction,
        'per_page'    => $request->integer('per_page', 25),
      ],
    ]);
  }

  public function store(Request $request)
  {
    $data = $this->validateClient($request);

    $client = Client::create($data);

    return back()->with('success', "Client « {$client->nom} » créé.");
  }

  public function update(Request $request, Client $client)
  {
    $data = $this->validateClient($request, $client->id);

    $client->update($data);

    return back()->with('success', "Client « {$client->nom} » mis à jour.");
  }

  public function destroy(Client $client)
  {
    $client->delete();

    return back()->with('success', "Client « {$client->nom} » supprimé.");
  }

  protected function validateClient(Request $request, ?int $ignoreId = null): array
  {
    return $request->validate([
      'nom'          => 'required|string|max:255',
      'telephone'    => [
        'nullable',
        'string',
        'max:30',
        // unicité du téléphone si renseigné
        Rule::unique('clients', 'telephone')->ignore($ignoreId),
      ],
      'adresse'      => 'nullable|string|max:255',
      'type_client'  => 'required|in:gros,detail',
      'solde_actuel' => 'nullable|numeric|min:0',
    ]);
  }
}
