<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventaireLigne extends Model
{
    use HasFactory;

    protected $table = 'inventaire_lignes';

    protected $fillable = [
        'inventaire_id',
        'produit_id',
        'quantite_theorique',
        'quantite_physique',
        'ecart',
        'prix_unitaire',
        'valeur_ecart',
        'note',
    ];

    protected $casts = [
        'quantite_theorique' => 'integer',
        'quantite_physique'  => 'integer',
        'ecart'              => 'integer',
        'prix_unitaire'      => 'decimal:2',
        'valeur_ecart'       => 'decimal:2',
    ];

    // ---------------------------------------------------------------
    // Relations
    // ---------------------------------------------------------------

    public function inventaire()
    {
        return $this->belongsTo(Inventaire::class);
    }

    public function produit()
    {
        return $this->belongsTo(Produit::class);
    }

    // ---------------------------------------------------------------
    // Accesseurs
    // ---------------------------------------------------------------

    /**
     * Y a-t-il un écart entre théorique et physique ?
     */
    public function getAvecEcartAttribute(): bool
    {
        return $this->ecart !== 0;
    }

    /**
     * L'écart est-il un manque (stock physique < théorique) ?
     */
    public function getEstManqueAttribute(): bool
    {
        return $this->ecart < 0;
    }

    /**
     * L'écart est-il un surplus (stock physique > théorique) ?
     */
    public function getEstSurplusAttribute(): bool
    {
        return $this->ecart > 0;
    }

    /**
     * Libellé lisible de l'écart.
     */
    public function getLibelleEcartAttribute(): string
    {
        if ($this->ecart === 0) return 'Aucun écart';
        return $this->ecart > 0
            ? "+{$this->ecart} (surplus)"
            : "{$this->ecart} (manque)";
    }
}