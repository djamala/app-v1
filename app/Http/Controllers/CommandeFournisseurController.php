<?php

namespace App\Http\Controllers;

use App\Exceptions\VenteException;
use App\Models\CommandeFournisseur;
use App\Models\CommandeFournisseurLigne;
use App\Models\Fournisseur;
use App\Models\Produit;
use App\Services\CommandeFournisseurService;
use App\Services\PrixAchatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CommandeFournisseurController extends Controller
{
  public function __construct(
    private CommandeFournisseurService $commandeService,
    private PrixAchatService $prixAchatService
  ) {}

  /* ============================================================
       LISTE
       ============================================================ */

  public function index(Request $request)
  {
    $request->validate([
      'search'         => 'nullable|string|max:100',
      'fournisseur_id' => 'nullable|exists:fournisseurs,id',
      'statut'         => 'nullable|in:brouillon,commandee,recue_partielle,recue,cloturee,annulee',
      'date_debut'     => 'nullable|date_format:Y-m-d',
      'date_fin'       => 'nullable|date_format:Y-m-d|after_or_equal:date_debut',
      'per_page'       => 'nullable|integer|in:10,25,50,100',
      'sort'           => 'nullable|in:numero_commande,date_commande,total,reste_a_payer,reste_a_recevoir',
      'direction'      => 'nullable|in:asc,desc',
    ]);

    $query = CommandeFournisseur::query()
      ->with(['fournisseur:id,nom', 'user:id,name'])
      ->withCount(['lignes', 'receptions'])
      ->withSum('lignes', 'quantite_commandee')
      ->withSum('lignes', 'quantite_recue')
      ->withSum(
        [
          'lignes as reste_a_recevoir_sum' => fn($q) =>
          $q->whereColumn('quantite_recue', '<', 'quantite_commandee')
        ],
        \DB::raw('quantite_commandee - quantite_recue')
      )
      ->withMax('receptions', 'date_reception')
      ->withMax('receptions', 'id');

    // Filtres (inchangés)
    if ($request->filled('search')) {
      $query->where('numero_commande', 'like', '%' . $request->input('search') . '%');
    }
    if ($request->filled('fournisseur_id')) {
      $query->where('fournisseur_id', $request->integer('fournisseur_id'));
    }
    if ($request->filled('statut')) {
      $query->where('statut', $request->input('statut'));
    }
    if ($request->filled('date_debut')) {
      $query->whereDate('date_commande', '>=', $request->input('date_debut'));
    }
    if ($request->filled('date_fin')) {
      $query->whereDate('date_commande', '<=', $request->input('date_fin'));
    }

    // ⚠️ Clone AVANT orderBy/paginate pour les totaux filtrés
    $baseQuery = clone $query;

    $sort = in_array($request->input('sort'), [
      'numero_commande',
      'date_commande',
      'total',
      'reste_a_payer',
      'reste_a_recevoir'
    ], true) ? $request->input('sort') : 'date_commande';
    $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';

    if ($sort === 'reste_a_recevoir') {
      $query->orderBy('reste_a_recevoir_sum', $direction);
    } else {
      $query->orderBy($sort, $direction);
    }

    $commandes = $query
      ->paginate($request->integer('per_page', 25))
      ->withQueryString()
      ->through(fn(CommandeFournisseur $c) => [
        'id'                    => $c->id,
        'numero_commande'       => $c->numero_commande,
        'fournisseur'           => $c->fournisseur?->only(['id', 'nom']),
        'user'                  => $c->user?->only(['id', 'name']),
        'statut'                => $c->statut,
        'libelle_statut'        => $c->libelle_statut,
        'date_commande'         => $c->date_commande?->toDateString(),
        'date_livraison_prevue' => $c->date_livraison_prevue?->toDateString(),
        'date_livraison_reelle' => $c->date_livraison_reelle?->toDateString(),
        'total'                 => (float) $c->total,
        'montant_paye'          => (float) $c->montant_paye,
        'reste_a_payer'         => (float) $c->reste_a_payer,
        'lignes_count'          => (int) $c->lignes_count,

        // 🆕 Réceptions
        'receptions_count'      => (int) $c->receptions_count,
        'derniere_reception'    => $c->receptions_max_date_reception
          ? \Carbon\Carbon::parse($c->receptions_max_date_reception)->toDateString()
          : null,
        'derniere_reception_id' => $c->receptions_max_id,

        // 🆕 Reste à recevoir & progression
        'quantite_totale_commandee' => (int) ($c->lignes_sum_quantite_commandee ?? 0),
        'quantite_totale_recue'     => (int) ($c->lignes_sum_quantite_recue ?? 0),
        'reste_a_recevoir'          => (int) ($c->reste_a_recevoir_sum ?? 0),
        'progression'               => $c->lignes_sum_quantite_commandee > 0
          ? round(($c->lignes_sum_quantite_recue / $c->lignes_sum_quantite_commandee) * 100)
          : null,
      ]);

    $totaux = [
      'total_commandes'      => (clone $baseQuery)->whereNotIn('statut', ['brouillon', 'annulee'])->count(),
      'en_cours'             => (clone $baseQuery)->enCours()->count(),
      'recues_partiellement' => (clone $baseQuery)->where('statut', 'recue_partielle')->count(),
      'recues'               => (clone $baseQuery)->where('statut', 'recue')->count(),
      'cloturees'            => (clone $baseQuery)->where('statut', 'cloturee')->count(),

      // 💰 Solde dû
      'total_solde_du'       => (float) (clone $baseQuery)
        ->whereNotIn('statut', ['brouillon', 'annulee', 'cloturee'])
        ->where('reste_a_payer', '>', 0)
        ->sum('reste_a_payer'),

      // 📦 Total unités restantes à recevoir
      'total_reste_a_recevoir' => (int) DB::table('commande_fournisseur_lignes')
        ->join('commandes_fournisseurs', 'commandes_fournisseurs.id', '=', 'commande_fournisseur_lignes.commande_fournisseur_id')
        ->whereIn(
          'commandes_fournisseurs.id',
          (clone $baseQuery)->where('statut', 'recue_partielle')->select('id')
        )
        ->whereColumn('quantite_recue', '<', 'quantite_commandee')
        ->sum(DB::raw('quantite_commandee - quantite_recue')),

      // 📅 Nombre de réceptions du mois
      'receptions_ce_mois' => \App\Models\Reception::whereMonth('date_reception', now()->month)
        ->whereYear('date_reception', now()->year)
        ->count(),
    ];

    return Inertia::render('commandes/Index', [
      'commandes'    => $commandes,
      'totaux'       => $totaux,
      'fournisseurs' => Fournisseur::actif()->orderBy('nom')->get(['id', 'nom']),
      'filters'      => [
        'search'         => $request->search,
        'fournisseur_id' => $request->fournisseur_id,
        'statut'         => $request->statut,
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
  public function create()
  {
    return Inertia::render('commandes/Create', [
      'fournisseurs' => Fournisseur::actif()->orderBy('nom')->get(['id', 'nom']),
      'produits'     => Produit::actif()->with('stock')->get()->map(fn($p) => [
        'id'                => $p->id,
        'nom'               => $p->nom,
        'code_barre'        => $p->code_barre,
        'prix_achat'        => (float) $p->prix_achat,
        'unite'             => $p->unite,
        'stock_actuel'      => (int) ($p->stock?->quantite ?? 0),
      ]),
    ]);
  }

  /* ============================================================
       ENREGISTREMENT
       ============================================================ */
  public function store(Request $request)
  {
    $validated = $request->validate([
      'fournisseur_id'          => 'required|exists:fournisseurs,id',
      'lignes'                  => 'required|array|min:1',
      'lignes.*.produit_id'     => 'required|exists:produits,id',
      'lignes.*.quantite'       => 'required|integer|min:1',
      'lignes.*.prix_unitaire'  => 'required|numeric|min:0',
      'date_commande'           => 'nullable|date',
      'date_livraison_prevue'   => 'nullable|date|after_or_equal:date_commande',
      'note'                    => 'nullable|string|max:1000',
    ]);

    $fournisseur = Fournisseur::findOrFail($validated['fournisseur_id']);

    $commande = $this->commandeService->creer(
      $fournisseur,
      $validated['lignes'],
      $validated['date_commande'] ?? null,
      $validated['date_livraison_prevue'] ?? null,
      $validated['note'] ?? null
    );

    return redirect()
      ->route('commandes.show', $commande->id)
      ->with('success', 'Commande créée.');
  }

  /* ============================================================
       DÉTAIL
       ============================================================ */

  public function show(CommandeFournisseur $commande)
  {
    $commande->load([
      'fournisseur',
      'user:id,name',
      'lignes.produit.unite',
      'lignes.produit.categorie',
      'factures.paiements.user:id,name',
    ]);


    return Inertia::render('commandes/Show', [
      'commande' => [
        'id'                    => $commande->id,
        'numero_commande'       => $commande->numero_commande,
        'statut'                => $commande->statut,
        'libelle_statut'        => $commande->libelle_statut,
        'date_commande'         => $commande->date_commande?->toDateString(),
        'date_livraison_prevue' => $commande->date_livraison_prevue?->toDateString(),
        'date_livraison_reelle' => $commande->date_livraison_reelle?->toDateString(),
        'total'                 => (float) $commande->total,
        'montant_paye'          => (float) $commande->montant_paye,
        'reste_a_payer'         => (float) $commande->reste_a_payer,
        'note'                  => $commande->note,
        'fournisseur'           => $commande->fournisseur?->only(['id', 'nom', 'telephone', 'email']),
        'user'                  => $commande->user?->only(['id', 'name']),
        'lignes'                => $commande->lignes->map(fn($l) => [
          'id'                 => $l->id,
          'produit'            => $l->produit ? [
            'id'         => $l->produit->id,
            'nom'        => $l->produit->nom,
            'code_barre' => $l->produit->code_barre,
            'unite'      => $l->produit->unite?->symbole ?? $l->produit->unite?->nom ?? '—',
            'categorie'  => $l->produit->categorie?->nom,
          ] : null,
          'quantite_commandee' => $l->quantite_commandee,
          'quantite_recue'     => $l->quantite_recue,
          'quantite_restante'  => $l->quantite_restante,
          'prix_unitaire'      => (float) $l->prix_unitaire,
          'prix_unitaire_reel' => (float) ($l->prix_unitaire_reel ?? $l->prix_unitaire),
          'sous_total'         => (float) $l->sous_total,
          'sous_total_reel'    => (float) ($l->sous_total_reel ?? $l->sous_total),
          'ecart_prix'         => (float) ($l->ecart_prix ?? 0),
          'note_ecart'         => $l->note_ecart,
          'est_recue'          => $l->est_recue,
          'est_partielle'      => $l->est_partielle,
        ]),

        'factures' => $commande->factures->map(fn($f) => [
          'id'             => $f->id,
          'numero_facture' => $f->numero_facture,
          'date_facture'   => $f->date_facture?->toDateString(),
          'montant_ttc'    => (float) $f->montant_ttc,
          'montant_paye'   => $f->montant_paye,
          'reste_a_payer'  => $f->reste_a_payer,
          'statut'         => $f->statut,
        ]),
        // ✅ Paiements aplatis depuis toutes les factures liées
        'paiements' => $commande->factures
          ->flatMap->paiements
          ->map(fn($p) => [
            'id'            => $p->id,
            'montant'       => (float) $p->montant,
            'reference'     => $p->reference,
            'date_paiement' => $p->date_paiement?->toDateString(),
            'note'          => $p->note,
            'user'          => $p->user?->only(['id', 'name']),
            'facture'       => $p->facture ? [
              'id'             => $p->facture->id,
              'numero_facture' => $p->facture->numero_facture,
            ] : null,
          ]),
      ],
    ]);
  }


  public function reception(CommandeFournisseur $commande)
  {
    if (!in_array($commande->statut, ['commandee', 'recue_partielle'])) {
      return redirect()
        ->route('commandes.show', $commande)
        ->with('error', "Cette commande ne peut pas être réceptionnée.");
    }

    $commande->load(['fournisseur', 'lignes.produit.unite', 'lignes.produit.categorie']);

    $lignes = $commande->lignes
      ->filter(fn($l) => $l->quantite_restante > 0)
      ->values();

    return Inertia::render('commandes/Reception', [
      'commande' => [
        'id'                    => $commande->id,
        'numero_commande'       => $commande->numero_commande,
        'statut'                => $commande->statut,
        'libelle_statut'        => $commande->libelle_statut,
        'date_commande'         => $commande->date_commande?->toDateString(),
        'date_livraison_prevue' => $commande->date_livraison_prevue?->toDateString(),
        'fournisseur'           => $commande->fournisseur?->only(['id', 'nom']),
        'lignes'                => $lignes->map(fn($l) => [
          'id'                 => $l->id,
          'produit'            => $l->produit ? [
            'id'        => $l->produit->id,
            'nom'       => $l->produit->nom,
            'unite'     => $l->produit->unite?->symbole ?? $l->produit->unite?->nom ?? '—',
            'categorie' => $l->produit->categorie?->nom,
          ] : null,
          'quantite_commandee' => $l->quantite_commandee,
          'quantite_recue'     => $l->quantite_recue,
          'quantite_restante'  => $l->quantite_restante,
          'prix_unitaire'      => (float) $l->prix_unitaire,
          'prix_unitaire_reel' => (float) ($l->prix_unitaire_reel ?? $l->prix_unitaire),
          'note_ecart'         => $l->note_ecart,
        ]),
      ],
    ]);
  }

  // /* ============================================================
  //      VALIDER (brouillon → commandee)
  //      ============================================================ */
  public function valider(CommandeFournisseur $commande)
  {
    try {
      $this->commandeService->valider($commande);
    } catch (\App\Exceptions\VenteException $e) {
      return back()->withErrors(['statut' => $e->getMessage()]);
    }

    return back()->with('success', 'Commande validée.');
  }

  // /* ============================================================
  //      RÉCEPTIONNER
  //      ============================================================ */

  public function receptionner(Request $request, CommandeFournisseur $commande)
  {
    // 🛡️ 1. Statut autorisé
    if (! in_array($commande->statut, ['commandee', 'recue_partielle'])) {
      throw ValidationException::withMessages([
        'receptions' => "Cette commande ne peut plus être réceptionnée (statut : {$commande->libelle_statut}).",
      ]);
    }

    // 🛡️ 2. Validation renforcée
    $validated = $request->validate([
      'receptions' => [
        'required',
        'array',
        'min:1',
        function ($attribute, $value, $fail) {
          $ids = array_column($value, 'ligne_id');
          if (count($ids) !== count(array_unique($ids))) {
            $fail('Une même ligne ne peut pas être réceptionnée deux fois dans le même envoi.');
          }
        },
      ],
      'receptions.*.ligne_id' => [
        'required',
        'integer',
        Rule::exists('commande_fournisseur_lignes', 'id')
          ->where('commande_fournisseur_id', $commande->id),
      ],
      // 'receptions.*.quantite' => [
      //   'required',
      //   'integer',
      //   'min:1',
      //   function ($attribute, $value, $fail) use ($request) {
      //     preg_match('/receptions\.(\d+)\.quantite/', $attribute, $m);
      //     $ligneId = $request->input("receptions.{$m[1]}.ligne_id");
      //     if (! $ligneId) return;

      //     $ligne = CommandeFournisseurLigne::find($ligneId);
      //     if (! $ligne) return;

      //     if ($value > $ligne->quantite_restante) {
      //       $fail("La quantité réceptionnée ({$value}) dépasse la quantité restante ({$ligne->quantite_restante}).");
      //     }
      //   },
      // ],
      'receptions.*.quantite' => [
        'required',
        'integer',
        'min:1',
        function ($attribute, $value, $fail) use ($request) {
          // $attribute = "receptions.0.quantite"
          // $value = la quantité
          $parts = explode('.', $attribute);
          $index = $parts[1] ?? null;
          if ($index === null) return;

          $ligneId = $request->input("receptions.{$index}.ligne_id");
          if (! $ligneId) return;

          $ligne = CommandeFournisseurLigne::find($ligneId);
          if (! $ligne) return;

          if ($value > $ligne->quantite_restante) {
            $fail("La quantité réceptionnée ({$value}) dépasse la quantité restante ({$ligne->quantite_restante}).");
          }
        },
      ],
      'receptions.*.prix_unitaire_reel' => 'nullable|numeric|min:0',
      'receptions.*.note_ecart'         => 'nullable|string|max:255',
      'date_reception' => [
        'nullable',
        'date',
        'before_or_equal:today',
        'after_or_equal:' . now()->subYear()->toDateString(),
      ],
      'mettre_a_jour_prix' => 'nullable|boolean',
    ], [
      'receptions.*.ligne_id.exists'   => "La ligne sélectionnée n'appartient pas à cette commande.",
      'date_reception.before_or_equal' => "La date de réception ne peut pas être dans le futur.",
      'date_reception.after_or_equal'  => "La date de réception est trop ancienne.",
    ]);

    // 🛡️ 3. Motif obligatoire si écart de prix
    foreach ($validated['receptions'] as $index => $reception) {
      $ligne = CommandeFournisseurLigne::find($reception['ligne_id']);
      $prixACommande = (float) $ligne->prix_unitaire;
      $prixReel      = isset($reception['prix_unitaire_reel'])
        ? (float) $reception['prix_unitaire_reel']
        : $prixACommande;

      if (
        abs($prixReel - $prixACommande) > 0.001
        && empty(trim($reception['note_ecart'] ?? ''))
      ) {
        throw ValidationException::withMessages([
          "receptions.{$index}.note_ecart" =>
          "Un motif est requis lorsque le prix réel diffère du prix commandé (« {$ligne->produit->nom} »).",
        ]);
      }
    }

    // 🛡️ 4. Appel au service (qui gère déjà sa propre transaction)
    try {
      $this->commandeService->receptionner(
        $commande,
        $validated['receptions'],
        $validated['date_reception'] ?? null,
        (bool) ($validated['mettre_a_jour_prix'] ?? false)
      );
    } catch (VenteException $e) {
      return back()->withErrors(['receptions' => $e->getMessage()]);
    } catch (ValidationException $e) {
      throw $e;
    } catch (\Throwable $e) {
      report($e);
      return back()->withErrors([
        'receptions' => "Une erreur inattendue est survenue. Contactez le support si le problème persiste.",
      ]);
    }

    return back()->with('success', 'Réception enregistrée.');
  }


  // cloturer()  — méthode séparée à créer
  public function cloturer(Request $request, CommandeFournisseur $commande)
  {

    // Autorisé uniquement depuis livree ou partielle
    if (!in_array($commande->statut, ['recue', 'recue_partielle'])) {
      throw ValidationException::withMessages([
        'statut' => "Cette commande ne peut pas être clôturée (statut : {$commande->libelle_statut}).",
      ]);
    }

    DB::transaction(function () use ($commande) {
      $commande->update([
        'statut'       => 'cloturee',
        'date_cloture' => now(),
        'cloture_par'  => auth()->id(),
      ]);
    });

    return back()->with('success', 'Commande clôturée.');
  }

  /* ============================================================
       ANNULER
       ============================================================ */
  public function annuler(Request $request, CommandeFournisseur $commande)
  {
    $validated = $request->validate([
      'motif' => 'required|string|min:5|max:500',
    ]);

    try {
      $this->commandeService->annuler($commande, $validated['motif']);
    } catch (\App\Exceptions\VenteException $e) {
      return back()->withErrors(['motif' => $e->getMessage()]);
    }

    return back()->with('success', 'Commande annulée.');
  }
}
