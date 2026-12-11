<?php

namespace App\Http\Controllers;

use App\Models\Produit;
use App\Models\Client;
use App\Models\MoyenPaiement;
use Inertia\Inertia;

class CaisseController extends Controller
{
  public function index()
  {
    return Inertia::render('caisse/Index', [
      'produits' => Produit::with(['stock', 'categorie', 'unite'])
        ->actif()
        ->get()
        ->map(fn($p) => [
          'id'                => $p->id,
          'uuid'              => $p->uuid,
          'nom'               => $p->nom,
          'code_barre'        => $p->code_barre,
          'categorie'         => $p->categorie?->nom,
          'categorie_id'      => $p->categorie_id,
          'image_url'         => $p->image_url,
          'prix_vente_detail' => (float) $p->prix_vente_detail,
          'prix_vente_gros'   => (float) ($p->prix_vente_gros ?? 0),
          'seuil_gros'        => $p->seuil_gros,
          'seuil_alerte'      => $p->seuil_alerte,
          'unite'             => $p->unite?->symbole ?? $p->unite?->nom ?? '—',
          'unite_id'          => $p->unite_id,
          'quantite'          => $p->stock?->quantite ?? 0,
        ]),
      'clients' => Client::orderBy('nom')
        ->get()
        ->map(fn($c) => [
          'id'           => $c->id,
          'nom'          => $c->nom,
          'telephone'    => $c->telephone,
          'type_client'  => $c->type_client,
          'solde_actuel' => (float) $c->solde_actuel,
        ]),
      'moyens' => MoyenPaiement::orderBy('ordre')
        ->where('actif', true)
        ->get()
        ->map(fn($m) => [
          'id'    => $m->id,
          'nom'   => $m->nom,
          'icone' => $m->icone,
          'code'  => $m->code
        ]),
    ]);
  }
}
