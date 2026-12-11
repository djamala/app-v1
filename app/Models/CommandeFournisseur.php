<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class CommandeFournisseur extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'commandes_fournisseurs';

    protected $fillable = [
        'uuid',
        'numero_commande',
        'fournisseur_id',
        'user_id',
        'statut',
        'date_commande',
        'date_livraison_prevue',
        'date_livraison_reelle',
        'total',
        'montant_paye',
        'reste_a_payer',
        'note',
        'is_synced',
    ];

    protected $casts = [
        'date_commande'          => 'date',
        'date_livraison_prevue'  => 'date',
        'date_livraison_reelle'  => 'date',
        'total'                  => 'decimal:2',
        'montant_paye'           => 'decimal:2',
        'reste_a_payer'          => 'decimal:2',
        'is_synced'              => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (CommandeFournisseur $commande) {
            if (empty($commande->uuid)) {
                $commande->uuid = (string) Str::uuid();
            }
        });
    }

    // ---------------------------------------------------------------
    // Relations
    // ---------------------------------------------------------------

    public function fournisseur()
    {
        return $this->belongsTo(Fournisseur::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lignes()
    {
        return $this->hasMany(CommandeFournisseurLigne::class, 'commande_fournisseur_id');
    }

    public function paiements()
    {
        return $this->hasMany(PaiementFournisseur::class, 'commande_fournisseur_id');
    }

    public function mouvementsStock()
    {
        return $this->hasMany(MouvementStock::class, 'commande_fournisseur_id');
    }

    // ---------------------------------------------------------------
    // Accesseurs
    // ---------------------------------------------------------------

    public function getEstSoldeeAttribute(): bool
    {
        return $this->reste_a_payer <= 0;
    }

    public function getEstAnnuleeAttribute(): bool
    {
        return $this->statut === 'annulee';
    }

    public function getEstRecueAttribute(): bool
    {
        return $this->statut === 'recue';
    }

    /**
     * Quantité totale commandée (toutes lignes).
     */
    public function getQuantiteTotaleCommandeeAttribute(): int
    {
        return (int) $this->lignes()->sum('quantite_commandee');
    }

    /**
     * Quantité totale reçue (toutes lignes).
     */
    public function getQuantiteTotaleRecueAttribute(): int
    {
        return (int) $this->lignes()->sum('quantite_recue');
    }

    /**
     * Libellé lisible du statut.
     */
    public function getLibelleStatutAttribute(): string
    {
        return match ($this->statut) {
            'brouillon'       => 'Brouillon',
            'commandee'       => 'Commandée',
            'recue_partielle' => 'Reçue partiellement',
            'recue'           => 'Reçue',
            'annulee'         => 'Annulée',
            default           => $this->statut,
        };
    }

    // ---------------------------------------------------------------
    // Scopes
    // ---------------------------------------------------------------

    public function scopeEnCours($query)
    {
        return $query->whereIn('statut', ['commandee', 'recue_partielle']);
    }

    public function scopeRecues($query)
    {
        return $query->where('statut', 'recue');
    }

    public function scopeNonSoldees($query)
    {
        return $query->where('reste_a_payer', '>', 0)
                     ->where('statut', '!=', 'annulee');
    }

    public function scopeEntreDates($query, $debut, $fin)
    {
        return $query->whereBetween('date_commande', [$debut, $fin]);
    }
}