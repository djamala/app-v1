<?php

namespace App\Http\Controllers;

use App\Models\Produit;
use App\Models\Client;
use Inertia\Inertia;

class CaisseController extends Controller
{
    public function index()
    {
        return Inertia::render('caisse/Index', [
            'produits' => Produit::with('stock')
            ->actif()
            ->get()
            ->map(fn ($p) => [
                'id'                => $p->id,
                'uuid'              => $p->uuid,
                'nom'               => $p->nom,
                'code_barre'        => $p->code_barre,
                'categorie'         => $p->categorie,
                'image_url'         => $p->image_url, // ← ajout
                'prix_vente_detail' => (float) $p->prix_vente_detail,
                'prix_vente_gros'   => (float) ($p->prix_vente_gros ?? 0),
                'seuil_gros'        => $p->seuil_gros,
                'seuil_alerte'      => $p->seuil_alerte,
                'unite'             => $p->unite,
                'quantite'          => $p->stock?->quantite ?? 0,
            ]),
            'clients' => Client::orderBy('nom')
                ->get()
                ->map(fn ($c) => [
                    'id'           => $c->id,
                    'nom'          => $c->nom,
                    'telephone'    => $c->telephone,
                    'type_client'  => $c->type_client,
                    'solde_actuel' => (float) $c->solde_actuel,
                ]),
        ]);
    }
}
