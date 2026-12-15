<?php

namespace App\Http\Controllers;

use App\Exceptions\VenteException;
use App\Http\Requests\RemboursementRequest;
use App\Models\MoyenPaiement;
use App\Models\Vente;
use App\Services\CreditService;
use App\Services\VenteService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class VenteController extends Controller
{


  public function index(Request $request)
  {
    $request->validate([
      'date_debut' => 'nullable|date_format:Y-m-d',
      'date_fin'   => 'nullable|date_format:Y-m-d',
      'per_page'   => 'nullable|integer|in:10,25,50,100',
      'statut'     => 'nullable|in:payee,credit,annulee',
      'type_vente' => 'nullable|in:detail,gros',
      'sort'       => 'nullable|in:id,numero_recu,created_at,total,montant_paye,reste_a_payer',
      'direction'  => 'nullable|in:asc,desc',
    ]);

    $query = Vente::query()
      ->with(['client:id,nom', 'user:id,name'])
      ->withSum('lignes as nombre_articles', 'quantite');

    // -----------------------------------------------------------
    // Recherche
    // -----------------------------------------------------------
    if ($request->filled('search')) {
      $query->where('numero_recu', 'like', '%' . $request->input('search') . '%');
    }

    // -----------------------------------------------------------
    // Type de vente
    // -----------------------------------------------------------
    if ($request->filled('type_vente')) {
      $query->where('type_vente', $request->input('type_vente'));
    }

    // -----------------------------------------------------------
    // Statut (payée / crédit / annulée)
    // -----------------------------------------------------------
    // switch ($request->input('statut')) {
    //   case 'payee':
    //     $query->whereNull('annulee_at')
    //       ->where('reste_a_payer', '<=', 0);
    //     break;
    //   case 'credit':
    //     $query->whereNull('annulee_at')
    //       ->where('reste_a_payer', '>', 0);
    //     break;
    //   case 'annulee':
    //     $query->whereNotNull('annulee_at');
    //     break;
    // }

    switch ($request->input('statut')) {
      case 'payee':
        $query->whereNull('annulee_at')->where('reste_a_payer', '<=', 0);
        break;
      case 'partielle':
        $query->whereNull('annulee_at')
          ->where('montant_paye', '>', 0)
          ->where('reste_a_payer', '>', 0);
        break;
      case 'credit':
        $query->whereNull('annulee_at')
          ->where('montant_paye', '<=', 0)
          ->where('reste_a_payer', '>', 0);
        break;
      case 'non_soldees':
        $query->whereNull('annulee_at')->where('reste_a_payer', '>', 0);
        break;
      case 'annulee':
        $query->whereNotNull('annulee_at');
        break;
    }

    // -----------------------------------------------------------
    // Dates
    // -----------------------------------------------------------
    $dateDebut = $request->date_debut;
    $dateFin   = $request->date_fin;

    if ($dateDebut && $dateFin && $dateDebut > $dateFin) {
      [$dateDebut, $dateFin] = [$dateFin, $dateDebut];
    }

    if ($dateDebut) {
      $query->where('created_at', '>=', Carbon::parse($dateDebut)->startOfDay());
    }
    if ($dateFin) {
      $query->where('created_at', '<=', Carbon::parse($dateFin)->endOfDay());
    }

    // -----------------------------------------------------------
    // Tri
    // -----------------------------------------------------------
    $allowedSorts = ['id', 'numero_recu', 'created_at', 'total', 'montant_paye', 'reste_a_payer'];
    $sort = in_array($request->sort, $allowedSorts, true) ? $request->sort : 'created_at';
    $direction = $request->direction === 'asc' ? 'asc' : 'desc';

    // -----------------------------------------------------------
    // Pagination (page 1 si filtres appliqués)
    // -----------------------------------------------------------
    $page = $request->hasAny(['search', 'type_vente', 'statut', 'date_debut', 'date_fin'])
      ? 1
      : $request->integer('page', 1);

    $ventes = $query
      ->orderBy($sort, $direction)
      ->paginate($request->integer('per_page', 25), ['*'], 'page', $page)
      ->withQueryString()
      // ->through(fn(Vente $v) => [
      //   'id'               => $v->id,
      //   'numero_recu'      => $v->numero_recu,
      //   'created_at'       => $v->created_at->toIso8601String(),
      //   'client'           => $v->client ? [
      //     'id'  => $v->client->id,
      //     'nom' => $v->client->nom,
      //   ] : null,
      //   'user'             => $v->user ? [
      //     'id'   => $v->user->id,
      //     'name' => $v->user->name,
      //   ] : null,
      //   'type_vente'       => $v->type_vente,
      //   'total'            => (float) $v->total,
      //   'montant_paye'     => (float) $v->montant_paye,
      //   'reste_a_payer'    => (float) $v->reste_a_payer,
      //   'nombre_articles'  => (int) ($v->nombre_articles ?? 0),
      //   'annulee_at'       => $v->annulee_at?->toIso8601String(),
      //   'motif_annulation' => $v->motif_annulation,
      // ]);

      ->through(fn($v) => [
        'id'               => $v->id,
        'numero_recu'      => $v->numero_recu,
        'created_at'       => $v->created_at->toIso8601String(),
        'client'           => $v->client?->only(['id', 'nom']),
        'user'             => $v->user?->only(['id', 'name']),
        'type_vente'       => $v->type_vente,
        'total'            => (float) $v->total,
        'montant_paye'     => (float) $v->montant_paye,
        'reste_a_payer'    => (float) $v->reste_a_payer,
        'nombre_articles'  => (int) ($v->nombre_articles ?? 0),
        'annulee_at'       => $v->annulee_at?->toIso8601String(),
        'motif_annulation' => $v->motif_annulation,
      ]);

    $moyens = MoyenPaiement::orderBy('ordre')
      ->where('actif', true)
      ->get()
      ->map(fn($m) => [
        'id'    => $m->id,
        'nom'   => $m->nom,
        'icone' => $m->icone,
        'code'  => $m->code
      ]);

    return Inertia::render('ventes/Index', [
      'ventes'  => $ventes,
      'moyens' => $moyens,
      'filters' => [
        'search'     => $request->search,
        'type_vente' => $request->type_vente,
        'statut'     => $request->statut,
        'date_debut' => $dateDebut,
        'date_fin'   => $dateFin,
        'sort'       => $sort,
        'direction'  => $direction,
        'per_page'   => $request->integer('per_page', 25),
      ],
    ]);
  }

  public function store(Request $request, VenteService $venteService)
  {



    $validated = $request->validate([
      'uuid'                => 'nullable|uuid',
      'lignes'              => 'required|array|min:1',
      'lignes.*.produit_id' => 'required|exists:produits,id',
      'lignes.*.quantite'   => 'required|integer|min:1',
      'lignes.*.type_prix'  => 'nullable|in:auto,detail,gros',
      'mode_paiement'       => 'required|in:comptant,credit,partiel',
      'moyen_paiement_id'   => ['required_unless:mode_paiement,credit', 'prohibited_if:mode_paiement,credit', 'nullable', 'exists:moyens_paiement,id'],
      'client_id'           => ['required_if:mode_paiement,credit,partiel', 'nullable', 'exists:clients,id'],
      'montant_paye'        => ['exclude_unless:mode_paiement,partiel,comptant', 'required', 'numeric', 'gt:0'],
      'note'                => 'nullable|string',
    ]);

    // comptant : null = le service encaisse le total ; credit : rien encaissé
    $montantPaye = match ($validated['mode_paiement']) {
      'credit'  => 0.0,
      'partiel' => (float) $validated['montant_paye'],
      'comptant' => (float) $validated['montant_paye'],
      default   => null,
    };



    $vente = $venteService->enregistrer(
      lignes: $validated['lignes'],
      moyenPaiementId: $validated['moyen_paiement_id'] ?? null,
      clientId: $validated['client_id'] ?? null,
      montantPaye: $montantPaye,
      note: $validated['note'] ?? null,
      userId: $request->user()->id,
    );

    return redirect()
      ->route('pos')
      ->with('vente', $vente->load('lignes', 'client', 'moyenPaiement'));
  }

  // app/Http/Controllers/VenteController.php

  public function annuler(Request $request, Vente $vente, VenteService $venteService)
  {
    $request->validate([
      'motif' => 'required|string|min:5|max:500',
    ]);

    try {
      $venteService->annuler($vente, $request->input('motif'));
    } catch (\App\Exceptions\VenteException $e) {
      return back()->withErrors(['motif' => $e->getMessage()]);
    }

    return redirect()
      ->route('caisse.index')
      ->with('success', "Vente {$vente->numero_recu} annulée.");
  }

  public function supprimerDefinitivement(Vente $vente): void
  {
    // Garde-fous
    if ($vente->est_annulee === false) {
      throw new VenteException('Annulez la vente avant de la supprimer.');
    }

    if ($vente->created_at->diffInHours(now()) > 24) {
      throw new VenteException('Suppression impossible : vente de plus de 24h.');
    }

    if (! auth()->user()->isAdmin()) {
      throw new VenteException('Seul un administrateur peut supprimer.');
    }

    DB::transaction(function () use ($vente) {
      // Les mouvements de stock et crédits ont déjà été restitués
      // lors de l'annulation → on peut supprimer en sécurité
      $vente->lignes()->delete();
      $vente->creditTransactions()->delete();
      $vente->mouvementsStock()->delete();
      $vente->delete(); // soft delete (grâce à SoftDeletes)
    });
  }

  // app/Http/Controllers/VenteController.php

  public function rembourser(RemboursementRequest $request, Vente $vente, CreditService $creditService)
  {
    $validated = $request->validated();
    $montant   = (float) $validated['montant'];

    DB::transaction(function () use ($vente, $validated, $montant, $creditService) {
      $creditService->enregistrerRemboursement(
        clientId: (int) $vente->client_id,
        moyenPaiementId: (int) $validated['moyen_paiement_id'],
        montant: $montant,
        vente: $vente,
        note: $validated['note']
          ?? "Remboursement vente {$vente->numero_recu}",
      );
    });

    // return redirect()
    //   ->route('ventes.index')
    //   ->with('success', "Remboursement de {$montant} FCFA enregistré.");
    return $this->redirectAfterRemplacement($request, $vente, $montant);
  }

  /**
   * Redirige vers la page d'où vient l'utilisateur.
   * Fallback : la fiche de la vente (contexte le plus pertinent).
   */
  protected function redirectAfterRemplacement(Request $request, Vente $vente, float $montant)
  {
    $success = "Remboursement de {$montant} FCFA enregistré.";

    // 1. Si le front a envoyé une URL de retour explicite, on l'utilise
    if ($request->filled('redirect_to')) {
      $target = $request->input('redirect_to');

      // sécurité : uniquement des URLs internes
      if (str_starts_with($target, '/') && ! str_starts_with($target, '//')) {
        return redirect($target)->with('success', $success);
      }
    }

    // 2. Sinon, on revient à la page précédente (Referer) avec fallback
    return back(
      fallback: route('ventes.show', $vente)
    )->with('success', $success);
  }

  public function show(Vente $vente)
  {
    $vente->load([
      'client:id,nom,telephone',
      'user:id,name',
      'annuleePar:id,name',
      'lignes.produit:id,nom,reference,prix_achat,prix_vente_detail,prix_vente_gros',
      'mouvementsStock' => fn($q) => $q
        ->with(['produit:id,nom,reference', 'user:id,name'])
        ->latest('created_at'),
      'creditTransactions' => fn($q) => $q
        ->with('user:id,name')
        ->latest('created_at'),
    ]);

    return Inertia::render('ventes/Show', [
      'vente' => [
        'id'              => $vente->id,
        'uuid'            => $vente->uuid,
        'numero_recu'     => $vente->numero_recu,
        'type_vente'      => $vente->type_vente,
        'total'           => (float) $vente->total,
        'montant_paye'    => (float) $vente->montant_paye,
        'reste_a_payer'   => (float) $vente->reste_a_payer,
        'mode_paiement'   => $vente->mode_paiement,
        'note'            => $vente->note,
        'is_synced'       => (bool) $vente->is_synced,
        'created_at'      => $vente->created_at?->toIso8601String(),
        'updated_at'      => $vente->updated_at?->toIso8601String(),

        // --- Statut / accesseurs
        'est_payee'       => $vente->est_payee,
        'est_a_credit'    => $vente->est_a_credit,
        'est_annulee'     => $vente->est_annulee,
        'nombre_articles' => $vente->nombre_articles,
        'benefice'        => (float) $vente->benefice,
        'annulee_at'      => $vente->annulee_at?->toIso8601String(),
        'motif_annulation' => $vente->motif_annulation,

        // --- Relations
        'client' => $vente->client?->only(['id', 'nom', 'telephone']),
        'user'   => $vente->user?->only(['id', 'name']),
        'annulee_par' => $vente->annuleePar?->only(['id', 'name']),

        // --- Lignes
        'lignes' => $vente->lignes->map(fn($l) => [
          'id'            => $l->id,
          'produit_id'    => $l->produit_id,
          'quantite'      => (int) $l->quantite,
          'prix_unitaire' => (float) $l->prix_unitaire,
          'total_ligne'   => (float) ($l->prix_unitaire * $l->quantite),
          'produit'       => $l->produit?->only([
            'id',
            'nom',
            'reference',
          ]),
        ])->values(),

        // --- Mouvements de stock liés à cette vente
        'mouvements_stock' => $vente->mouvementsStock->map(fn($m) => [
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
        ])->values(),

        // --- Transactions de crédit liées
        'credit_transactions' => $vente->creditTransactions->map(fn($t) => [
          'id'         => $t->id,
          'montant'    => (float) $t->montant,
          'type'       => $t->type,
          'created_at' => $t->created_at?->toIso8601String(),
          'user'       => $t->user?->only(['id', 'name']),
        ])->values(),
      ],
    ]);
  }
}
