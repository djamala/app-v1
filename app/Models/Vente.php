<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Vente extends Model
{
  use HasFactory, SoftDeletes;

  protected $fillable = [
    'uuid',
    'numero_recu',
    'client_id',
    'type_vente',
    'total',
    'montant_paye',
    'reste_a_payer',
    'mode_paiement',
    'moyen_paiement_id',
    'note',
    'is_synced',
    'user_id',
    'annulee_at',
    'annulee_par',
    'motif_annulation'
  ];

  protected $casts = [
    'total'         => 'decimal:2',
    'montant_paye'  => 'decimal:2',
    'reste_a_payer' => 'decimal:2',
    'is_synced'     => 'boolean',
    'annulee_at'    => 'datetime',
  ];

  protected static function booted(): void
  {
    static::creating(function (Vente $vente) {
      if (empty($vente->uuid)) {
        $vente->uuid = (string) Str::uuid();
      }
    });
  }

  // ---------------------------------------------------------------
  // Relations
  // ---------------------------------------------------------------

  public function client()
  {
    return $this->belongsTo(Client::class);
  }

  public function lignes()
  {
    return $this->hasMany(VenteLigne::class);
  }

  public function mouvementsStock()
  {
    return $this->hasMany(MouvementStock::class);
  }

  public function creditTransactions()
  {
    return $this->hasMany(CreditTransaction::class);
  }

  public function user()
  {
    return $this->belongsTo(User::class);
  }

  public function moyenPaiement()
  {
    return $this->belongsTo(MoyenPaiement::class);
  }

    // ---------------------------------------------------------------
    // Accesseurs
    // ---------------------------------------------------------------

  /**
   * La vente est-elle entièrement payée ?
   */
  public function getEstPayeeAttribute(): bool
  {
    return $this->reste_a_payer <= 0;
  }

  /**
   * La vente est-elle à crédit (total ou partiel) ?
   */
  public function getEstACreditAttribute(): bool
  {
    return $this->reste_a_payer > 0;
  }

  /**
   * Nombre total d'articles vendus.
   */
  public function getNombreArticlesAttribute(): int
  {
    return $this->lignes->sum('quantite');
  }

  /**
   * Montant de la remise accordée (si prix détail appliqué alors que gros dispo).
   */
  public function getBeneficeAttribute(): float
  {
    // Calcul simple : total - coût d'achat des articles vendus
    return $this->lignes->sum(function ($ligne) {
      return ($ligne->prix_unitaire - $ligne->produit->prix_achat) * $ligne->quantite;
    });
  }

  // ---------------------------------------------------------------
  // Scopes
  // ---------------------------------------------------------------

  public function scopeDuJour($query)
  {
    return $query->whereDate('created_at', today());
  }

  public function scopeACredit($query)
  {
    return $query->where('reste_a_payer', '>', 0);
  }

  public function scopePayees($query)
  {
    return $query->where('reste_a_payer', '<=', 0);
  }

  public function scopeDetail($query)
  {
    return $query->where('type_vente', 'detail');
  }

  public function scopeGros($query)
  {
    return $query->where('type_vente', 'gros');
  }

  public function scopeEntreDates($query, $debut, $fin)
  {
    return $query->whereBetween('created_at', [$debut, $fin]);
  }

  public function scopeNonSync($query)
  {
    return $query->where('is_synced', false);
  }

  public function getEstAnnuleeAttribute(): bool
  {
    return ! is_null($this->annulee_at);
  }

  public function scopeActives($query)
  {
    return $query->whereNull('annulee_at');
  }

  public function scopeAnnulees($query)
  {
    return $query->whereNotNull('annulee_at');
  }

  public function annuleePar()
  {
    return $this->belongsTo(User::class, 'annulee_par');
  }
}
