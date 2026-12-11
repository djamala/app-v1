<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Fournisseur extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'nom',
        'contact',
        'telephone',
        'email',
        'adresse',
        'note',
        'actif',
        'is_synced',
    ];

    protected $casts = [
        'actif'     => 'boolean',
        'is_synced' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Fournisseur $fournisseur) {
            if (empty($fournisseur->uuid)) {
                $fournisseur->uuid = (string) Str::uuid();
            }
        });
    }

    // ---------------------------------------------------------------
    // Relations
    // ---------------------------------------------------------------

    public function commandes()
    {
        return $this->hasMany(CommandeFournisseur::class);
    }

    public function paiements()
    {
        return $this->hasMany(PaiementFournisseur::class);
    }

    // ---------------------------------------------------------------
    // Accesseurs
    // ---------------------------------------------------------------

    /**
     * Total dû au fournisseur (somme des restes à payer sur commandes).
     */
    public function getSoldeDuAttribute(): float
    {
        return (float) $this->commandes()
            ->whereNotIn('statut', ['annulee'])
            ->sum('reste_a_payer');
    }

    /**
     * Nombre de commandes en cours (non reçues, non annulées).
     */
    public function getCommandesEnCoursAttribute(): int
    {
        return $this->commandes()
            ->whereIn('statut', ['commandee', 'recue_partielle'])
            ->count();
    }

    // ---------------------------------------------------------------
    // Scopes
    // ---------------------------------------------------------------

    public function scopeActif($query)
    {
        return $query->where('actif', true);
    }

    public function scopeRecherche($query, string $terme)
    {
        return $query->where(function ($q) use ($terme) {
            $q->where('nom', 'like', "%{$terme}%")
              ->orWhere('telephone', 'like', "%{$terme}%")
              ->orWhere('contact', 'like', "%{$terme}%");
        });
    }
}