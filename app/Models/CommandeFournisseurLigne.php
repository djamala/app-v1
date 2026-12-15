<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CommandeFournisseurLigne extends Model
{
    use HasFactory;

    protected $table = 'commande_fournisseur_lignes';

    protected $fillable = [
        'commande_fournisseur_id',
        'produit_id',
        'quantite_commandee',
        'quantite_recue',
        'prix_unitaire',
        'sous_total',
        'sous_total_reel',
        'prix_unitaire_reel',
        'ecart_prix',
        'note_ecart',
    ];

    protected $casts = [
        'quantite_commandee' => 'integer',
        'quantite_recue'     => 'integer',
        'prix_unitaire'      => 'decimal:2',
        'sous_total'         => 'decimal:2',
    ];

    // ---------------------------------------------------------------
    // Relations
    // ---------------------------------------------------------------

    public function commande()
    {
        return $this->belongsTo(CommandeFournisseur::class, 'commande_fournisseur_id');
    }

    public function produit()
    {
        return $this->belongsTo(Produit::class);
    }

    // ---------------------------------------------------------------
    // Accesseurs
    // ---------------------------------------------------------------

    /**
     * Quantité restant à recevoir.
     */
    public function getQuantiteRestanteAttribute(): int
    {
        return max(0, $this->quantite_commandee - $this->quantite_recue);
    }

    /**
     * La ligne est-elle entièrement reçue ?
     */
    public function getEstRecueAttribute(): bool
    {
        return $this->quantite_recue >= $this->quantite_commandee;
    }

    /**
     * La ligne est-elle partiellement reçue ?
     */
    public function getEstPartielleAttribute(): bool
    {
        return $this->quantite_recue > 0 && $this->quantite_recue < $this->quantite_commandee;
    }
}