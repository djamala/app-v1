<?php

namespace App\Http\Controllers;

use App\Models\CommandeFournisseur;
use App\Models\FactureFournisseur;
use App\Models\Fournisseur;
use App\Models\MoyenPaiement;
use App\Models\Reception;
use App\Services\FactureFournisseurService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class FactureFournisseurController extends Controller
{
  public function __construct(
    private readonly FactureFournisseurService $service
  ) {}

  /* ============================================================
       LISTE
       ============================================================ */
  public function index(Request $request)
  {
    $request->validate([
      'search'         => 'nullable|string|max:100',
      'fournisseur_id' => 'nullable|exists:fournisseurs,id',
      'statut'         => 'nullable|in:brouillon,validee,partiellement_payee,payee,annulee',
      'en_retard'      => 'nullable|boolean',
      'date_debut'     => 'nullable|date_format:Y-m-d',
      'date_fin'       => 'nullable|date_format:Y-m-d|after_or_equal:date_debut',
      'per_page'       => 'nullable|integer|in:10,25,50,100',
      'sort'           => 'nullable|in:numero_facture,date_facture,date_echeance,montant_ttc',
      'direction'      => 'nullable|in:asc,desc',
    ]);

    $query = FactureFournisseur::query()
      ->with(['fournisseur:id,nom', 'user:id,name'])
      ->withCount(['receptions', 'paiements'])
      ->withSum('paiements as paiements_sum_montant', 'montant'); // ← évite N+1 sur montant_paye

    // Filtres
    if ($request->filled('search')) {
      $s = '%' . $request->input('search') . '%';
      $query->where(function ($q) use ($s) {
        $q->where('numero_facture', 'like', $s)
          ->orWhereHas('fournisseur', fn($f) => $f->where('nom', 'like', $s));
      });
    }
    if ($request->filled('fournisseur_id')) {
      $query->where('fournisseur_id', $request->integer('fournisseur_id'));
    }
    if ($request->filled('statut')) {
      $query->where('statut', $request->input('statut'));
    }
    if ($request->boolean('en_retard')) {
      $query->enRetard();
    }
    if ($request->filled('date_debut')) {
      $query->whereDate('date_facture', '>=', $request->input('date_debut'));
    }
    if ($request->filled('date_fin')) {
      $query->whereDate('date_facture', '<=', $request->input('date_fin'));
    }

    // Tri
    $sort = $request->input('sort', 'date_facture');
    $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';
    $query->orderBy($sort, $direction);

    $factures = $query
      ->paginate($request->integer('per_page', 25))
      ->withQueryString()
      ->through(fn(FactureFournisseur $f) => [
        'id'             => $f->id,
        'uuid'           => $f->uuid,
        'numero_facture' => $f->numero_facture,
        'fournisseur'    => $f->fournisseur?->only(['id', 'nom']),
        'user'           => $f->user?->only(['id', 'name']),
        'date_facture'   => $f->date_facture?->toDateString(),
        'date_echeance'  => $f->date_echeance?->toDateString(),
        'montant_ht'     => (float) $f->montant_ht,
        'montant_tva'    => (float) $f->montant_tva,
        'montant_ttc'    => (float) $f->montant_ttc,
        'montant_paye'   => (float) $f->montant_paye,
        'reste_a_payer'  => (float) $f->reste_a_payer,
        'statut'         => $f->statut,
        'en_retard'      => $f->estEnRetard(),
        'receptions_count' => (int) $f->receptions_count,
        'paiements_count'  => (int) $f->paiements_count,
      ]);

    // Totaux — basés sur une nouvelle requête (sans pagination)
    $baseQuery = FactureFournisseur::query();
    $totaux = [
      'total_factures' => (clone $baseQuery)->count(),
      'brouillon'      => (clone $baseQuery)->where('statut', 'brouillon')->count(),
      'validees'       => (clone $baseQuery)->where('statut', 'validee')->count(),
      'partielles'     => (clone $baseQuery)->where('statut', 'partiellement_payee')->count(),
      'payees'         => (clone $baseQuery)->where('statut', 'payee')->count(),
      'en_retard'      => (clone $baseQuery)->enRetard()->count(),
      'montant_du'     => (float) (clone $baseQuery)
        ->whereNotIn('statut', ['payee', 'annulee'])
        ->whereRaw('montant_ttc > (SELECT COALESCE(SUM(montant), 0) FROM paiements_fournisseurs WHERE facture_fournisseur_id = factures_fournisseurs.id)')
        ->sum('montant_ttc'),
    ];

    return Inertia::render('factures-fournisseurs/Index', [
      'factures'     => $factures,
      'totaux'       => $totaux,
      'fournisseurs' => Fournisseur::actif()->orderBy('nom')->get(['id', 'nom']),
      'filters'      => [
        'search'         => $request->search,
        'fournisseur_id' => $request->fournisseur_id,
        'statut'         => $request->statut,
        'en_retard'      => $request->boolean('en_retard'),
        'date_debut'     => $request->date_debut,
        'date_fin'       => $request->date_fin,
        'sort'           => $sort,
        'direction'      => $direction,
        'per_page'       => $request->integer('per_page', 25),
      ],
    ]);
  }

  /* ============================================================
       FORMULAIRE CRÉATION
       ============================================================ */

  public function create(Request $request)
  {
    $receptionId = $request->integer('reception_id');

    // ================================================================
    // Mode 1 : depuis une réception spécifique
    // ================================================================
    if ($receptionId) {
      $reception = Reception::with([
        'commande.fournisseur:id,nom',
        'lignes.commandeLigne.produit.categorie',
        'lignes.commandeLigne.produit.unite',
      ])->findOrFail($receptionId);

      if ($reception->factures()->exists()) {
        return redirect()
          ->route('receptions.show', $reception->id)
          ->with('error', 'Cette réception est déjà rattachée à une facture.');
      }

      return Inertia::render('factures-fournisseurs/Create', [
        'mode'            => 'depuis_reception',
        'receptionSource' => [
          'id'               => $reception->id,
          'numero_reception' => $reception->numero_reception,
          'date_reception'   => $reception->date_reception?->toDateString(),
          'montant_total'    => $this->calculerMontantReception($reception),
          'fournisseur'      => $reception->commande?->fournisseur?->only(['id', 'nom']),
          'commande'         => $reception->commande?->only(['id', 'numero_commande']),
          'commande_id'      => $reception->commande_fournisseur_id, // ← utile pour le front
        ],
        'commandeSource'         => null,
        'receptionsNonFacturees' => collect(),
        'fournisseurs'           => collect(),
      ]);
    }

    // ================================================================
    // Mode 2 : saisie libre (par défaut)
    // ================================================================
    $receptionsNonFacturees = Reception::query()
      ->whereDoesntHave('factures')
      ->whereHas('commande.fournisseur')
      ->with([
        'commande:id,numero_commande,fournisseur_id',
        'commande.fournisseur:id,nom',
      ])
      ->withSum('lignes as montant_total', 'sous_total')
      ->orderByDesc('date_reception')
      ->get()
      ->groupBy(fn($r) => $r->commande->fournisseur_id)
      ->map(fn($group) => [
        'fournisseur' => $group->first()->commande->fournisseur->only(['id', 'nom']),
        'receptions'  => $group->map(fn($r) => [
          'id'               => $r->id,
          'numero_reception' => $r->numero_reception,
          'date_reception'   => $r->date_reception?->toDateString(),
          'montant'          => (float) ($r->montant_total ?? 0),
        ]),
      ])
      ->values();

    return Inertia::render('factures-fournisseurs/Create', [
      'mode'                   => 'libre',
      'receptionSource'        => null,
      'commandeSource'         => null,
      'receptionsNonFacturees' => $receptionsNonFacturees,
      'fournisseurs'           => Fournisseur::actif()->orderBy('nom')->get(['id', 'nom']),
    ]);
  }

  /* ============================================================
       ENREGISTREMENT
       ============================================================ */
  public function store(Request $request)
  {
    $validated = $request->validate([
      'numero_facture'          => 'required|string|max:100|unique:factures_fournisseurs,numero_facture',
      'fournisseur_id'          => 'required|exists:fournisseurs,id',
      'commande_fournisseur_id' => 'nullable|exists:commandes_fournisseurs,id',
      'date_facture'            => 'required|date',
      'date_echeance'           => 'nullable|date|after_or_equal:date_facture',
      'montant_ht'              => 'required|numeric|min:0',
      'montant_tva'             => 'nullable|numeric|min:0',
      'fichier'                 => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
      'note'                    => 'nullable|string|max:2000',
      'reception_ids'           => 'nullable|array',
      'reception_ids.*'         => 'exists:receptions,id',
    ]);


    // Upload fichier si présent
    if ($request->hasFile('fichier')) {
      $validated['fichier_path'] = $request->file('fichier')->store('factures', 'public');
    }
    unset($validated['fichier']);

    $facture = $this->service->creer(
      $validated,
      $validated['reception_ids'] ?? []
    );

    return redirect()
      ->route('factures-fournisseurs.show', $facture)
      ->with('success', "Facture {$facture->numero_facture} enregistrée.");
  }

  /* ============================================================
       DÉTAIL
       ============================================================ */
  public function show(FactureFournisseur $facture)
  {
    $facture->load([
      'fournisseur',
      'user:id,name',
      'receptions.commande:id,numero_commande,fournisseur_id',
      'paiements.user:id,name',
      'paiements.moyenPaiement:id,nom',
    ]);

    return Inertia::render('factures-fournisseurs/Show', [
      'facture' => [
        'id'              => $facture->id,
        'uuid'            => $facture->uuid,
        'numero_facture'  => $facture->numero_facture,
        'fournisseur'     => $facture->fournisseur?->only(['id', 'nom', 'email', 'telephone']),
        'user'            => $facture->user?->only(['id', 'name']),
        'date_facture'    => $facture->date_facture?->toDateString(),
        'date_echeance'   => $facture->date_echeance?->toDateString(),
        'montant_ht'      => (float) $facture->montant_ht,
        'montant_tva'     => (float) $facture->montant_tva,
        'montant_ttc'     => (float) $facture->montant_ttc,
        'montant_paye'    => (float) $facture->montant_paye,
        'reste_a_payer'   => (float) $facture->reste_a_payer,
        'statut'          => $facture->statut,
        'en_retard'       => $facture->estEnRetard(),
        'fichier_path'    => $facture->fichier_path,
        'note'            => $facture->note,
        'created_at'      => $facture->created_at?->toIso8601String(),

        'receptions' => $facture->receptions->map(fn($r) => [
          'id'               => $r->id,
          'numero_reception' => $r->numero_reception,
          'date_reception'   => $r->date_reception?->toDateString(),
          'montant'          => $this->calculerMontantReception($r),
          'montant_affecte'  => (float) $r->pivot->montant_affecte,
          'commande'         => $r->commande?->only(['id', 'numero_commande']),
        ]),

        'paiements' => $facture->paiements->map(fn($p) => [
          'id'             => $p->id,
          'date_paiement'  => $p->date_paiement?->toDateString(),
          'montant'        => (float) $p->montant,
          'reference'      => $p->reference,
          'note'           => $p->note,
          'moyen_paiement' => $p->moyenPaiement?->only(['id', 'nom']),
          'user'           => $p->user?->only(['id', 'name']),
        ]),
      ],
      'moyensPaiement' => MoyenPaiement::actif()
        ->orderBy('nom')
        ->get(['id', 'nom']),
    ]);
  }

  /* ============================================================
       PAIEMENT
       ============================================================ */
  public function storePaiement(Request $request, FactureFournisseur $facture)
  {
    $validated = $request->validate([
      'date_paiement'     => 'required|date|before_or_equal:today',
      'montant'           => 'required|numeric|min:0.01',
      'moyen_paiement_id' => [
        'required',
        Rule::exists('moyens_paiement', 'id')->where('actif', true),
      ],
      'reference'         => 'nullable|string|max:100',
      'note'              => 'nullable|string|max:2000',
    ], [
      'date_paiement.before_or_equal' => 'La date de paiement ne peut pas être dans le futur.',
      'moyen_paiement_id.exists'      => 'Le moyen de paiement sélectionné est invalide ou désactivé.',
    ]);

    $this->service->enregistrerPaiement($facture, $validated);

    return back()->with('success', 'Paiement enregistré.');
  }

  /* ============================================================
       ANNULATION
       ============================================================ */
  public function annuler(Request $request, FactureFournisseur $facture)
  {
    $validated = $request->validate([
      'motif' => 'required|string|max:500',
    ]);

    $this->service->annuler($facture, $validated['motif']);

    return back()->with('success', 'Facture annulée.');
  }

  /* ============================================================
       HELPER — calcul du montant d'une réception
       ============================================================ */
  private function calculerMontantReception(Reception $reception): float
  {
    return (float) $reception->lignes()->sum('sous_total');
  }
}
