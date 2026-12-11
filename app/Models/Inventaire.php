<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Inventaire extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'reference',
        'statut',
        'date_inventaire',
        'date_validation',
        'user_id',
        'valide_par',
        'nb_produits',
        'nb_ecarts',
        'valeur_ecart',
        'note',
        'is_synced',
    ];

    protected $casts = [
        'date_inventaire' => 'date',
        'date_validation' => 'datetime',
        'nb_produits'     => 'integer',
        'nb_ecarts'       => 'integer',
        'valeur_ecart'    => 'decimal:2',
        'is_synced'       => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Inventaire $inventaire) {
            if (empty($inventaire->uuid)) {
                $inventaire->uuid = (string) Str::uuid();
            }
        });
    }

    // ---------------------------------------------------------------
    // Relations
    // ---------------------------------------------------------------

    public function lignes()
    {
        return $this->hasMany(InventaireLigne::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function validePar()
    {
        return $this->belongsTo(User::class, 'valide_par');
    }

    public function mouvementsStock()
    {
        return $this->hasMany(MouvementStock::class);
    }

    // ---------------------------------------------------------------
    // Accesseurs
    // ---------------------------------------------------------------

    public function getEstValideAttribute(): bool
    {
        return $this->statut === 'valide';
    }

    public function getEstEnCoursAttribute(): bool
    {
        return $this->statut === 'en_cours';
    }

    public function getLibelleStatutAttribute(): string
    {
        return match ($this->statut) {
            'brouillon' => 'Brouillon',
            'en_cours'  => 'En cours',
            'valide'    => 'Validé',
            'annule'    => 'Annulé',
            default     => $this->statut,
        };
    }

    /**
     * Pourcentage de produits avec écart.
     */
    public function getTauxEcartAttribute(): float
    {
        if ($this->nb_produits === 0) {
            return 0;
        }
        return round(($this->nb_ecarts / $this->nb_produits) * 100, 1);
    }

    // ---------------------------------------------------------------
    // Scopes
    // ---------------------------------------------------------------

    public function scopeValides($query)
    {
        return $query->where('statut', 'valide');
    }

    public function scopeEnCours($query)
    {
        return $query->where('statut', 'en_cours');
    }

    public function scopeAvecEcarts($query)
    {
        return $query->where('nb_ecarts', '>', 0);
    }

    public function scopeEntreDates($query, $debut, $fin)
    {
        return $query->whereBetween('date_inventaire', [$debut, $fin]);
    }
}