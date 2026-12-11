<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Unite extends Model
{
  use HasFactory, SoftDeletes;
  protected $fillable = [
    'nom',
    'reference',
    'description',
    'symbole',
    'actif',
  ];

  public function scopeRecherche($query, string $terme)
  {
    return $query->where(function ($q) use ($terme) {
      $q->where('nom', 'like', "%{$terme}%")
        ->orWhere('reference', 'like', "%{$terme}%");
    });
  }

  public function produits()
  {
    return $this->hasMany(Produit::class);
  }

  public function getLibelleAttribute(): string
  {
    return $this->symbole
      ? "{$this->nom} ({$this->symbole})"
      : $this->nom;
  }
}
