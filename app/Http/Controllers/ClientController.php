<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\CreditTransaction;
use App\Models\Vente;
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

  public function show(Request $request, Client $client)
  {
    /* ==============================================================
           1. VALIDATION DES FILTRES
           ============================================================== */
    $request->validate([
      'type'       => 'nullable|in:achat_credit,remboursement,ajustement',
      'date_debut' => 'nullable|date_format:Y-m-d',
      'date_fin'   => 'nullable|date_format:Y-m-d',
      'per_page'   => 'nullable|integer|in:10,25,50,100',
      'onglet'     => 'nullable|in:credits,ventes,remboursements',
    ]);

    /* ==============================================================
           2. CHARGEMENT DES RELATIONS DE BASE
           ============================================================== */
    // $client->load(['categorie:id,nom']);

    /* ==============================================================
           3. HISTORIQUE DES TRANSACTIONS DE CRÉDIT (filtré)
           ============================================================== */
    $creditsQuery = CreditTransaction::where('client_id', $client->id)
      ->with([
        'vente:id,numero_recu,total',
        'moyenPaiement:id,nom,icone,code',
        'user:id,name',
      ]);

    if ($request->filled('type')) {
      $creditsQuery->where('type', $request->input('type'));
    }
    if ($request->filled('date_debut')) {
      $creditsQuery->whereDate('created_at', '>=', $request->input('date_debut'));
    }
    if ($request->filled('date_fin')) {
      $creditsQuery->whereDate('created_at', '<=', $request->input('date_fin'));
    }

    $credits = $creditsQuery
      ->latest('created_at')
      ->paginate($request->integer('per_page', 25), ['*'], 'credits_page')
      ->withQueryString()
      ->through(fn(CreditTransaction $t) => [
        'id'             => $t->id,
        'uuid'           => $t->uuid,
        'type'           => $t->type,
        'montant'        => (float) $t->montant,     // signé
        'note'           => $t->note,
        'is_synced'      => (bool) $t->is_synced,
        'created_at'     => $t->created_at?->toIso8601String(),
        'vente'          => $t->vente?->only(['id', 'numero_recu', 'total']),
        'moyen_paiement' => $t->moyenPaiement ? [
          'id'    => $t->moyenPaiement->id,
          'nom'   => $t->moyenPaiement->nom,
          'icone' => $t->moyenPaiement->icone,
          'code'  => $t->moyenPaiement->code,
        ] : null,
        'user'           => $t->user?->only(['id', 'name']),
      ]);

    /* ==============================================================
           4. VENTES DU CLIENT
           ============================================================== */
    // ✅ ventes impayées
    $ventesImpayees = Vente::where('client_id', $client->id)
      ->whereNull('annulee_at')
      ->where('reste_a_payer', '>', 0)
      ->with('user:id,name')
      ->latest('created_at')
      ->get()
      ->map(fn($v) => [
        'id'            => $v->id,
        'numero_recu'   => $v->numero_recu,
        'total'         => (float) $v->total,
        'montant_paye'  => (float) $v->montant_paye,
        'reste_a_payer' => (float) $v->reste_a_payer,
        'statut'        => $v->statut,
        'created_at'    => $v->created_at?->toIso8601String(),
        'user'          => $v->user?->only(['id', 'name']),
      ]);

    // ✅ ventes récentes
    $ventesRecentes = Vente::where('client_id', $client->id)
      ->with('user:id,name')
      ->latest('created_at')
      ->limit(10)
      ->get()
      ->map(fn($v) => [
        'id'            => $v->id,
        'numero_recu'   => $v->numero_recu,
        'total'         => (float) $v->total,
        'montant_paye'  => (float) $v->montant_paye,
        'reste_a_payer' => (float) $v->reste_a_payer,
        'statut'        => $v->statut,
        'created_at'    => $v->created_at?->toIso8601String(),
      ]);

    /* ==============================================================
           5. KPI / STATISTIQUES
           ============================================================== */
    // Somme des crédits (montants positifs de type achat_credit)
    $totalCredit = (float) CreditTransaction::where('client_id', $client->id)
      ->where('type', 'achat_credit')
      ->sum('montant');

    // Somme des remboursements (montants négatifs en base → abs pour affichage)
    $totalRembourse = (float) abs(
      CreditTransaction::where('client_id', $client->id)
        ->where('type', 'remboursement')
        ->sum('montant')
    );

    // Somme des ajustements (peut être + ou -)
    $totalAjustement = (float) CreditTransaction::where('client_id', $client->id)
      ->where('type', 'ajustement')
      ->sum('montant');

    $nbVentes     = Vente::where('client_id', $client->id)->count();
    $nbImpayees   = $ventesImpayees->count();
    $caTotal      = (float) Vente::where('client_id', $client->id)
      ->whereNull('annulee_at')
      ->sum('total');

    $derniereTransaction = CreditTransaction::where('client_id', $client->id)
      ->latest('created_at')
      ->first();

    $soldeActuel = (float) $client->solde_actuel;

    /* ==============================================================
           6. RENDU INERTIA
           ============================================================== */
    return Inertia::render('clients/Show', [
      'client' => [
        'id'            => $client->id,
        'nom'           => $client->nom,
        'telephone'     => $client->telephone,
        'email'         => $client->email,
        'adresse'       => $client->adresse,
        'notes'         => $client->notes,
        'solde_actuel'  => $soldeActuel,
        'est_debiteur'  => $soldeActuel > 0,
        'est_crediteur' => $soldeActuel < 0,
        'categorie'     => $client->categorie?->only(['id', 'nom']),
        'created_at'    => $client->created_at?->toIso8601String(),
      ],
      'kpis' => [
        'solde_actuel'    => $soldeActuel,
        'total_credit'    => $totalCredit,
        'total_rembourse' => $totalRembourse,
        'total_ajustement' => $totalAjustement,
        'nb_ventes'       => $nbVentes,
        'nb_impayees'     => $nbImpayees,
        'ca_total'        => $caTotal,
        'derniere_transaction' => $derniereTransaction ? [
          'type'       => $derniereTransaction->type,
          'montant'    => (float) $derniereTransaction->montant,
          'created_at' => $derniereTransaction->created_at?->toIso8601String(),
        ] : null,
      ],
      'credits'         => $credits,
      'ventes_impayees' => $ventesImpayees,
      'ventes_recentes' => $ventesRecentes,
      'filters' => [
        'type'       => $request->type,
        'date_debut' => $request->date_debut,
        'date_fin'   => $request->date_fin,
        'per_page'   => $request->integer('per_page', 25),
        'onglet'     => $request->input('onglet', 'credits'),
      ],
    ]);
  }
}
