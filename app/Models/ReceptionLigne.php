<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReceptionLigne extends Model
{
    protected $fillable = [
        'reception_id',
        'commande_fournisseur_ligne_id',
        'quantite_recue',
        'quantite_restante_avant',
        'prix_unitaire_reel',
        'ecart_prix',
        'sous_total',
        'note_ecart',
    ];

    protected $casts = [
        'quantite_recue'          => 'integer',
        'quantite_restante_avant' => 'integer',
        'prix_unitaire_reel'      => 'float',
        'ecart_prix'              => 'float',
        'sous_total'              => 'float',
    ];

    public function reception()
    {
        return $this->belongsTo(Reception::class);
    }

    public function commandeLigne()
    {
        return $this->belongsTo(CommandeFournisseurLigne::class, 'commande_fournisseur_ligne_id');
    }
}