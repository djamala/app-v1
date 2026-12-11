<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Stock extends Model
{
    use HasFactory;

    protected $fillable = [
        'produit_id',
        'quantite',
    ];

    protected $casts = [
        'quantite' => 'integer',
    ];

    public function produit()
    {
        return $this->belongsTo(Produit::class);
    }

    /**
     * Indique si le stock est épuisé.
     */
    public function getEpuiseAttribute(): bool
    {
        return $this->quantite <= 0;
    }
}
