<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VenteLigne extends Model
{
  use HasFactory;

  protected $fillable = [
    'vente_id',
    'produit_id',
    'quantite',
    'type_prix',
    'prix_unitaire',
    'sous_total',
    'prix_achat_unitaire',
    'marge_unitaire',
  ];

  protected $casts = [
    'quantite'      => 'integer',
    'prix_unitaire' => 'decimal:2',
    'sous_total'    => 'decimal:2',
    'prix_achat_unitaire' => 'decimal:2',
    'marge_unitaire'      => 'decimal:2',
  ];

  // ---------------------------------------------------------------
  // Relations
  // ---------------------------------------------------------------

  public function vente()
  {
    return $this->belongsTo(Vente::class);
  }

  public function produit()
  {
    return $this->belongsTo(Produit::class);
  }

    // ---------------------------------------------------------------
    // Accesseurs
    // ---------------------------------------------------------------

  /**
   * Bénéfice réalisé sur cette ligne.
   */
    // public function getBeneficeAttribute(): float
    // {
    //     if (! $this->produit) {
    //         return 0;
    //     }

    //     return ((float) $this->prix_unitaire - (float) $this->produit->prix_achat) * $this->quantite;
    // }

  /**
   * Prix appliqué en mode gros ?
   */
  public function getEstPrixGrosAttribute(): bool
  {
    return $this->type_prix === 'gros';
  }

  public function getBeneficeAttribute(): float
  {
    return (float) $this->marge_unitaire * $this->quantite;
  }
}
