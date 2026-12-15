<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class HistoriquePrixProduit extends Model
{
    use HasFactory;

    protected $table = 'historique_prix_produits';

    protected $fillable = [
        'uuid', 'produit_id',
        'prix_achat_avant', 'prix_achat_apres',
        'variation', 'variation_pct',
        'source', 'commande_fournisseur_id', 'inventaire_id',
        'note', 'user_id',
    ];

    protected $casts = [
        'prix_achat_avant' => 'decimal:2',
        'prix_achat_apres' => 'decimal:2',
        'variation'        => 'decimal:2',
        'variation_pct'    => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function ($h) {
            if (empty($h->uuid)) $h->uuid = (string) Str::uuid();
        });
    }

    public function produit()
    {
        return $this->belongsTo(Produit::class);
    }

    public function commandeFournisseur()
    {
        return $this->belongsTo(CommandeFournisseur::class, 'commande_fournisseur_id');
    }

    public function inventaire()
    {
        return $this->belongsTo(Inventaire::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}