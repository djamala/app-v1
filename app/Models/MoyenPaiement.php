<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MoyenPaiement extends Model
{
  use HasFactory;

  protected $table = 'moyens_paiement';

  protected $fillable = [
    'uuid',
    'nom',
    'code',
    'icone',
    'actif',
    'necessite_reference',
    'ordre',
    'note',
  ];

  protected $casts = [
    'actif'                 => 'boolean',
    'necessite_reference'   => 'boolean',
    'ordre'                 => 'integer',
  ];

  protected static function booted(): void
  {
    static::creating(function (MoyenPaiement $m) {
      if (empty($m->uuid)) {
        $m->uuid = (string) Str::uuid();
      }
    });
  }

  /* ==============================================================
       SCOPES
       ============================================================== */

  public function scopeActif($query)
  {
    return $query->where('actif', true);
  }

  public function scopeOrdonne($query)
  {
    return $query->orderBy('ordre')->orderBy('nom');
  }

  /* ==============================================================
       ACCESSORS
       ============================================================== */

  public function getLibelleAttribute(): string
  {
    return $this->nom;
  }

  public function scopeRecherche($query, string $terme)
  {
    return $query->where(function ($q) use ($terme) {
      $q->where('nom', 'like', "%{$terme}%")
        ->orWhere('code', 'like', "%{$terme}%");
    });
  }
}
