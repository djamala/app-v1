<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Reception extends Model
{
  protected $fillable = [
    'commande_fournisseur_id',
    'numero_reception',
    'date_reception',
    'user_id',
    'statut',
    'note',
  ];

  protected $casts = [
    'date_reception' => 'date',
  ];

  protected static function booted(): void
  {
    static::creating(function (self $r) {
      $r->uuid ??= (string) Str::uuid();
      $r->numero_reception ??= app(\App\Services\GenerateurNumeroService::class)->suivant('REC');
    });
  }

  public function commande()
  {
    return $this->belongsTo(CommandeFournisseur::class, 'commande_fournisseur_id');
  }

  public function lignes()
  {
    return $this->hasMany(ReceptionLigne::class, 'reception_id');
  }

  public function user()
  {
    return $this->belongsTo(User::class);
  }

  public function getMontantTotalAttribute(): float
  {
    return (float) $this->lignes->sum('sous_total');
  }

  public function factures()
  {
    return $this->belongsToMany(
      FactureFournisseur::class,
      'facture_receptions',
      'reception_id',
      'facture_fournisseur_id'
    )->withPivot('montant_affecte')->withTimestamps();
  }

  
}
