<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\MoyenPaiement;
use App\Models\Vente;
use App\Services\CreditService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;

class CreditController extends Controller
{
    /* ============================================================
       CRÉDITS — vue par client
       ============================================================ */
    public function index(Request $request)
    {
        $request->validate([
            'search'    => 'nullable|string|max:100',
            'statut'    => 'nullable|in:tous,debiteurs,sans_dette',
            'per_page'  => 'nullable|integer|in:10,25,50,100',
            'sort'      => 'nullable|in:nom,solde_actuel,created_at',
            'direction' => 'nullable|in:asc,desc',
        ]);

        $query = Client::query()
            ->withCount('ventes')
            ->withSum(['ventes as total_credit' => fn ($q) => $q->whereNull('annulee_at')], 'reste_a_payer');

        // Recherche
        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(function ($q) use ($s) {
                $q->where('nom', 'like', "%{$s}%")
                  ->orWhere('telephone', 'like', "%{$s}%");
            });
        }

        // Filtre statut
        switch ($request->input('statut')) {
            case 'debiteurs':
                $query->where('solde_actuel', '>', 0);
                break;
            case 'sans_dette':
                $query->where('solde_actuel', '<=', 0);
                break;
        }

        // Tri
        $sort = in_array($request->input('sort'), ['nom', 'solde_actuel', 'created_at'], true)
            ? $request->input('sort')
            : 'solde_actuel';
        $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';

        $clients = $query
            ->orderBy($sort, $direction)
            ->paginate($request->integer('per_page', 25))
            ->withQueryString()
            ->through(fn (Client $c) => [
                'id'            => $c->id,
                'nom'           => $c->nom,
                'telephone'     => $c->telephone,
                'type_client'   => $c->type_client,
                'solde_actuel'  => (float) $c->solde_actuel,
                'ventes_count'  => (int) $c->ventes_count,
                'total_credit'  => (float) ($c->total_credit ?? 0),
                'created_at'    => $c->created_at->toIso8601String(),
            ]);

        // Totaux globaux (non filtrés) pour le bandeau
        $totaux = [
            'total_dette'       => (float) Client::where('solde_actuel', '>', 0)->sum('solde_actuel'),
            'nb_debiteurs'      => Client::where('solde_actuel', '>', 0)->count(),
            'total_ventes_credit' => (float) Vente::whereNull('annulee_at')
                ->where('reste_a_payer', '>', 0)
                ->sum('reste_a_payer'),
        ];

        return Inertia::render('credits/Index', [
            'clients' => $clients,
            'totaux'  => $totaux,
            'filters' => [
                'search'    => $request->search,
                'statut'    => $request->statut,
                'sort'      => $sort,
                'direction' => $direction,
                'per_page'  => $request->integer('per_page', 25),
            ],
        ]);
    }

    /* ============================================================
       DÉTAIL CRÉDIT D'UN CLIENT
       ============================================================ */
    public function show(Client $client)
    {
        $client->load([
            'ventes' => fn ($q) => $q->whereNull('annulee_at')
                ->where('reste_a_payer', '>', 0)
                ->latest(),
            'creditTransactions' => fn ($q) => $q->latest()->limit(50),
        ]);

        return Inertia::render('credits/Show', [
            'client' => [
                'id'           => $client->id,
                'nom'          => $client->nom,
                'telephone'    => $client->telephone,
                'adresse'      => $client->adresse,
                'type_client'  => $client->type_client,
                'solde_actuel' => (float) $client->solde_actuel,
                'ventes_non_soldees' => $client->ventes->map(fn ($v) => [
                    'id'            => $v->id,
                    'numero_recu'   => $v->numero_recu,
                    'created_at'    => $v->created_at->toIso8601String(),
                    'total'         => (float) $v->total,
                    'montant_paye'  => (float) $v->montant_paye,
                    'reste_a_payer' => (float) $v->reste_a_payer,
                ]),
                'transactions' => $client->creditTransactions->map(fn ($t) => [
                    'id'        => $t->id,
                    'type'      => $t->type,
                    'montant'   => (float) $t->montant,
                    'note'      => $t->note,
                    'vente_id'  => $t->vente_id,
                    'created_at'=> $t->created_at->toIso8601String(),
                ]),
            ],
        ]);
    }

    /* ============================================================
       IMPAYÉS — vue par vente
       ============================================================ */
    public function unpaid(Request $request)
    {
        $request->validate([
            'search'    => 'nullable|string|max:100',
            'client_id' => 'nullable|exists:clients,id',
            'date_debut'=> 'nullable|date_format:Y-m-d',
            'date_fin'  => 'nullable|date_format:Y-m-d',
            'per_page'  => 'nullable|integer|in:10,25,50,100',
            'sort'      => 'nullable|in:numero_recu,created_at,reste_a_payer',
            'direction' => 'nullable|in:asc,desc',
        ]);

        $query = Vente::query()
            ->with(['client:id,nom,telephone', 'user:id,name'])
            ->withSum('lignes as nombre_articles', 'quantite')
            ->whereNull('annulee_at')
            ->where('reste_a_payer', '>', 0);

        // Recherche reçu
        if ($request->filled('search')) {
            $query->where('numero_recu', 'like', '%' . $request->input('search') . '%');
        }

        // Filtre client
        if ($request->filled('client_id')) {
            $query->where('client_id', $request->integer('client_id'));
        }

        // Dates
        if ($request->filled('date_debut')) {
            $query->where('created_at', '>=', Carbon::parse($request->date_debut)->startOfDay());
        }
        if ($request->filled('date_fin')) {
            $query->where('created_at', '<=', Carbon::parse($request->date_fin)->endOfDay());
        }

        // Tri
        $sort = in_array($request->input('sort'), ['numero_recu', 'created_at', 'reste_a_payer'], true)
            ? $request->input('sort')
            : 'created_at';
        $direction = $request->input('direction') === 'asc' ? 'asc' : 'desc';

        $ventes = $query
            ->orderBy($sort, $direction)
            ->paginate($request->integer('per_page', 25))
            ->withQueryString()
            ->through(fn (Vente $v) => [
                'id'              => $v->id,
                'numero_recu'     => $v->numero_recu,
                'created_at'      => $v->created_at->toIso8601String(),
                'client'          => $v->client ? [
                    'id'        => $v->client->id,
                    'nom'       => $v->client->nom,
                    'telephone' => $v->client->telephone,
                ] : null,
                'user'            => $v->user?->only(['id', 'name']),
                'total'           => (float) $v->total,
                'montant_paye'    => (float) $v->montant_paye,
                'reste_a_payer'   => (float) $v->reste_a_payer,
                'nombre_articles' => (int) ($v->nombre_articles ?? 0),
                'type_vente'      => $v->type_vente,
            ]);

        // Totaux globaux
        $totaux = [
            'total_impaye'  => (float) Vente::whereNull('annulee_at')
                ->where('reste_a_payer', '>', 0)
                ->sum('reste_a_payer'),
            'nb_ventes'     => Vente::whereNull('annulee_at')
                ->where('reste_a_payer', '>', 0)
                ->count(),
            'nb_clients'    => Vente::whereNull('annulee_at')
                ->where('reste_a_payer', '>', 0)
                ->whereNotNull('client_id')
                ->distinct('client_id')
                ->count('client_id'),
        ];


      $moyens = MoyenPaiement::orderBy('ordre')
        ->where('actif', true)
        ->get()
        ->map(fn($m) => [
          'id'    => $m->id,
          'nom'   => $m->nom,
          'icone' => $m->icone,
          'code'  => $m->code
        ]);

        return Inertia::render('credits/Unpaid', [
            'ventes'  => $ventes,
            'totaux'  => $totaux,
            'moyens'  => $moyens,
            'clients' => Client::orderBy('nom')->get(['id', 'nom', 'telephone'])
                ->map(fn ($c) => [
                    'id' => $c->id,
                    'nom' => $c->nom,
                    'telephone' => $c->telephone,
                ]),
            'filters' => [
                'search'     => $request->search,
                'client_id'  => $request->client_id,
                'date_debut' => $request->date_debut,
                'date_fin'   => $request->date_fin,
                'sort'       => $sort,
                'direction'  => $direction,
                'per_page'   => $request->integer('per_page', 25),
            ],
        ]);
    }

    /* ============================================================
       REMBOURSER DEPUIS LA FICHE CRÉDIT (bonus)
       ============================================================ */
    public function rembourser(Request $request, Client $client, CreditService $creditService)
    {

    dd($request->all());
        $request->validate([
            'montant' => 'required|numeric|min:1|max:' . $client->solde_actuel,
            'note'    => 'nullable|string|max:500',
        ]);

        if ($client->solde_actuel <= 0) {
            return back()->withErrors(['montant' => 'Ce client n\'a aucune dette.']);
        }

        $creditService->enregistrerRemboursement(
            $client->id,
            (float) $request->input('montant'),
            $request->input('note') ?? 'Remboursement manuel'
        );

        return redirect()
            ->route('credits.show', $client->id)
            ->with('success', 'Remboursement enregistré.');
    }
}