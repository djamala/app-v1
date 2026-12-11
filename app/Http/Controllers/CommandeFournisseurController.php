<?php

namespace App\Http\Controllers;

use App\Models\CommandeFournisseur;
use App\Models\Fournisseur;
use App\Models\Produit;
use App\Services\CommandeFournisseurService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CommandeFournisseurController extends Controller
{
    public function __construct(
        private CommandeFournisseurService $commandeService
    ) {}

    /* ============================================================
       LISTE
       ============================================================ */
    public function index(Request $request)
    {
        $request->validate([
            'search'        => 'nullable|string|max:100',
            'fournisseur_id'=> 'nullable|exists:fournisseurs,id',
            'statut'        => 'nullable|in:brouillon,commandee,recue_partielle,recue,annulee',
            'date_debut'    => 'nullable|date_format:Y-m-d',
            'date_fin'      => 'nullable|date_format:Y-m-d',
            'per_page'      => 'nullable|integer|in:10,25,50,100',
            'sort'          => 'nullable|in:numero_commande,date_commande,total,reste_a_payer',
            'direction'     => 'nullable|in:asc,desc',
        ]);

        $query = CommandeFournisseur::query()
            ->with(['fournisseur:id,nom', 'user:id,name'])
            ->withCount('lignes');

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

        $sort = in_array($request->input('sort'), ['numero_commande', 'date_commande', 'total', 'reste_a_payer'], true)
            ? $request->input('sort')
            : 'date_commande';
        $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';

        $commandes = $query
            ->orderBy($sort, $direction)
            ->paginate($request->integer('per_page', 25))
            ->withQueryString()
            ->through(fn (CommandeFournisseur $c) => [
                'id'                => $c->id,
                'numero_commande'   => $c->numero_commande,
                'fournisseur'       => $c->fournisseur?->only(['id', 'nom']),
                'user'              => $c->user?->only(['id', 'name']),
                'statut'            => $c->statut,
                'libelle_statut'    => $c->libelle_statut,
                'date_commande'     => $c->date_commande?->toDateString(),
                'date_livraison_prevue' => $c->date_livraison_prevue?->toDateString(),
                'total'             => (float) $c->total,
                'montant_paye'      => (float) $c->montant_paye,
                'reste_a_payer'     => (float) $c->reste_a_payer,
                'lignes_count'      => (int) $c->lignes_count,
            ]);

        $totaux = [
            'total_commandes' => CommandeFournisseur::whereNotIn('statut', ['annulee'])->count(),
            'en_cours'        => CommandeFournisseur::enCours()->count(),
            'total_solde_du'  => (float) CommandeFournisseur::whereNotIn('statut', ['annulee'])->sum('reste_a_payer'),
        ];

        return Inertia::render('commandes/Index', [
            'commandes'   => $commandes,
            'totaux'      => $totaux,
            'fournisseurs'=> Fournisseur::actif()->orderBy('nom')->get(['id', 'nom']),
            'filters'     => [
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
            'produits'     => Produit::actif()->with('stock')->get()->map(fn ($p) => [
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
            'lignes.produit',
            'paiements.user:id,name',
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
                'lignes'                => $commande->lignes->map(fn ($l) => [
                    'id'                  => $l->id,
                    'produit'             => $l->produit?->only(['id', 'nom', 'code_barre', 'unite']),
                    'quantite_commandee'  => $l->quantite_commandee,
                    'quantite_recue'      => $l->quantite_recue,
                    'quantite_restante'   => $l->quantite_restante,
                    'prix_unitaire'       => (float) $l->prix_unitaire,
                    'sous_total'          => (float) $l->sous_total,
                    'est_recue'           => $l->est_recue,
                    'est_partielle'       => $l->est_partielle,
                ]),
                'paiements'             => $commande->paiements->map(fn ($p) => [
                    'id'            => $p->id,
                    'montant'       => (float) $p->montant,
                    'mode_paiement' => $p->mode_paiement,
                    'libelle_mode'  => $p->libelle_mode,
                    'reference'     => $p->reference,
                    'date_paiement' => $p->date_paiement?->toDateString(),
                    'user'          => $p->user?->only(['id', 'name']),
                ]),
            ],
        ]);
    }

    /* ============================================================
       VALIDER (brouillon → commandee)
       ============================================================ */
    public function valider(CommandeFournisseur $commande)
    {
        try {
            $this->commandeService->valider($commande);
        } catch (\App\Exceptions\VenteException $e) {
            return back()->withErrors(['statut' => $e->getMessage()]);
        }

        return back()->with('success', 'Commande validée.');
    }

    /* ============================================================
       RÉCEPTIONNER
       ============================================================ */
    public function receptionner(Request $request, CommandeFournisseur $commande)
    {
        $validated = $request->validate([
            'receptions'              => 'nullable|array',
            'receptions.*.ligne_id'   => 'required_with:receptions|exists:commande_fournisseur_lignes,id',
            'receptions.*.quantite'   => 'required_with:receptions|integer|min:0',
            'date_reception'          => 'nullable|date',
        ]);

        try {
            $this->commandeService->receptionner(
                $commande,
                $validated['receptions'] ?? [],
                $validated['date_reception'] ?? null
            );
        } catch (\App\Exceptions\VenteException $e) {
            return back()->withErrors(['receptions' => $e->getMessage()]);
        }

        return back()->with('success', 'Réception enregistrée.');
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