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
    'cloture_par',
    'date_cloture',
  ];

  protected $casts = [
    'date_commande'         => 'date',
    'date_livraison_prevue' => 'date',
    'date_livraison_reelle' => 'date',
    'date_cloture'          => 'date',
    'total'                 => 'decimal:2',
    'montant_paye'          => 'decimal:2',
    'reste_a_payer'         => 'decimal:2',
    'is_synced'             => 'boolean',
  ];

  protected static function booted(): void
  {
    static::creating(function (self $c) {
      $c->uuid ??= (string) Str::uuid();
      $c->numero_commande ??= app(\App\Services\GenerateurNumeroService::class)->suivant('CMD');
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

  public function cloturePar()
  {
    return $this->belongsTo(User::class, 'cloture_par');
  }

  public function lignes()
  {
    return $this->hasMany(CommandeFournisseurLigne::class, 'commande_fournisseur_id');
  }

  public function factures()
  {
    return $this->hasMany(FactureFournisseur::class, 'commande_fournisseur_id');
  }

  /**
   * Paiements via les factures (hasManyThrough).
   * ⚠️ Nécessite que factures_fournisseurs.commande_fournisseur_id existe.
   */
  public function paiements()
  {
    return $this->hasManyThrough(
      PaiementFournisseur::class,
      FactureFournisseur::class,
      'commande_fournisseur_id',  // clé sur factures
      'facture_fournisseur_id',   // clé sur paiements
      'id',
      'id'
    );
  }

  public function receptions()
  {
    return $this->hasMany(Reception::class, 'commande_fournisseur_id');
  }

  public function derniereReception()
  {
    return $this->hasOne(Reception::class, 'commande_fournisseur_id')
      ->latestOfMany('date_reception');
  }

  public function mouvementsStock()
  {
    return $this->hasMany(MouvementStock::class, 'commande_fournisseur_id');
  }

  // ---------------------------------------------------------------
  // Accesseurs — niveau commande (pas ligne)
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

  public function getEstPartielleAttribute(): bool
  {
    return $this->statut === 'recue_partielle';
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
   * Écart de prix total (somme des écarts de toutes les lignes).
   */
  public function getEcartPrixTotalAttribute(): float
  {
    return (float) $this->lignes()->sum('ecart_prix');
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

  /**
   * Pourcentage de réception (quantite recue / quantite commandee).
   */
  public function getTauxReceptionAttribute(): float
  {
    $commandee = $this->quantite_totale_commandee;
    if ($commandee === 0) return 0;

    return round(($this->quantite_totale_recue / $commandee) * 100, 1);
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
