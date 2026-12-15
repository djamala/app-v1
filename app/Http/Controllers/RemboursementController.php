<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\CreditTransaction;
use App\Models\Vente;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class RemboursementController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'search'     => 'nullable|string|max:100',
            'client_id'  => 'nullable|exists:clients,id',
            'date_debut' => 'nullable|date_format:Y-m-d',
            'date_fin'   => 'nullable|date_format:Y-m-d',
            'per_page'   => 'nullable|integer|in:10,25,50,100',
        ]);

        $dateDebut = $request->input('date_debut', now()->subDays(30)->toDateString());
        $dateFin   = $request->input('date_fin', now()->toDateString());

        if ($dateDebut > $dateFin) {
            [$dateDebut, $dateFin] = [$dateFin, $dateDebut];
        }

        $debut = Carbon::parse($dateDebut)->startOfDay();
        $fin   = Carbon::parse($dateFin)->endOfDay();

        $query = CreditTransaction::query()
            ->with([
                'client:id,nom,telephone',
                'vente:id,numero_recu',
                'user:id,name',
            ])
            ->where('type', 'remboursement')
            ->whereBetween('created_at', [$debut, $fin]);

        // Recherche (note ou nom client)
        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(function ($q) use ($s) {
                $q->where('note', 'like', "%{$s}%")
                  ->orWhereHas('client', fn ($c) => $c->where('nom', 'like', "%{$s}%"));
            });
        }

        if ($request->filled('client_id')) {
            $query->where('client_id', $request->integer('client_id'));
        }

        $remboursements = $query
            ->latest()
            ->paginate($request->integer('per_page', 25))
            ->withQueryString()
            ->through(fn (CreditTransaction $t) => [
                'id'         => $t->id,
                'uuid'       => $t->uuid,
                'montant'    => (float) abs($t->montant),
                'note'       => $t->note,
                'created_at' => $t->created_at->toIso8601String(),
                'client'     => $t->client ? [
                    'id'        => $t->client->id,
                    'nom'       => $t->client->nom,
                    'telephone' => $t->client->telephone,
                ] : null,
                'vente'      => $t->vente ? [
                    'id'          => $t->vente->id,
                    'numero_recu' => $t->vente->numero_recu,
                ] : null,
                'user'       => $t->user?->only(['id', 'name']),
            ]);

        // Totaux de la période
        $totaux = [
            'total'      => (float) CreditTransaction::where('type', 'remboursement')
                ->whereBetween('created_at', [$debut, $fin])
                ->sum(DB::raw('ABS(montant)')),
            'nb'         => CreditTransaction::where('type', 'remboursement')
                ->whereBetween('created_at', [$debut, $fin])
                ->count(),
            'aujourdhui' => (float) CreditTransaction::where('type', 'remboursement')
                ->whereDate('created_at', today())
                ->sum(DB::raw('ABS(montant)')),
        ];

        return Inertia::render('remboursements/Index', [
            'remboursements' => $remboursements,
            'totaux'         => $totaux,
            'clients'        => Client::orderBy('nom')->get(['id', 'nom', 'telephone']),
            'filters'        => [
                'search'     => $request->search,
                'client_id'  => $request->client_id,
                'date_debut' => $dateDebut,
                'date_fin'   => $dateFin,
                'per_page'   => $request->integer('per_page', 25),
            ],
        ]);
    }
}
