<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Produit extends Model
{
  use HasFactory, SoftDeletes;

  protected $fillable = [
    'uuid',
    'nom',
    'code_barre',
    'reference',
    'categorie_id',
    'unite_id',
    'prix_achat',
    'prix_vente_detail',
    'prix_vente_gros',
    'seuil_gros',
    'seuil_alerte',
    'unite',
    'actif',
    'is_synced',
    'image_path',
    'prix_achat_cmp',
    'prix_achat_maj_at',
  ];

  protected $casts = [
    'prix_achat'        => 'decimal:2',
    'prix_vente_detail' => 'decimal:2',
    'prix_vente_gros'   => 'decimal:2',
    'seuil_gros'        => 'integer',
    'seuil_alerte'      => 'integer',
    'actif'             => 'boolean',
    'is_synced'         => 'boolean',
    'prix_achat_cmp'     => 'decimal:2',
    'prix_achat_maj_at'  => 'datetime',
  ];

  protected $appends = ['image_url']; // ← expose l'URL dans le JSON

  protected static function booted(): void
  {
    static::creating(function (Produit $produit) {
      if (empty($produit->uuid)) {
        $produit->uuid = (string) Str::uuid();
      }
    });
  }




  // ---------------------------------------------------------------
  // Relations
  // ---------------------------------------------------------------

  public function stock()
  {
    return $this->hasOne(Stock::class);
  }

  public function mouvements()
  {
    return $this->hasMany(MouvementStock::class);
  }

  public function venteLignes()
  {
    return $this->hasMany(VenteLigne::class);
  }

  public function commandeLignes()
  {
    return $this->hasMany(CommandeFournisseurLigne::class);
  }

  public function inventaireLignes()
  {
    return $this->hasMany(InventaireLigne::class);
  }


  public function unite()
  {
    return $this->belongsTo(Unite::class);
  }

  public function categorie()
  {
    return $this->belongsTo(Categorie::class, 'categorie_id');
  }

  public function historiquePrix()
  {
    return $this->hasMany(HistoriquePrixProduit::class);
  }

    // ---------------------------------------------------------------
    // Accesseurs
    // ---------------------------------------------------------------

  /**
   * Quantité disponible (0 si aucun enregistrement de stock).
   */
  public function getQuantiteAttribute(): int
  {
    return $this->stock?->quantite ?? 0;
  }

  /**
   * Le produit est-il sous le seuil d'alerte ?
   */
  public function getEnAlerteAttribute(): bool
  {
    return $this->quantite <= $this->seuil_alerte;
  }

  /**
   * Le produit a-t-il un prix de gros défini ?
   */
  public function getAGrosAttribute(): bool
  {
    return ! is_null($this->prix_vente_gros);
  }

    // ---------------------------------------------------------------
    // Méthodes métier
    // ---------------------------------------------------------------

  /**
   * Retourne le prix unitaire selon la quantité et le type demandé.
   *
   * @param  int     $quantite
   * @param  string  $typePrix  'auto' | 'detail' | 'gros'
   */
  public function prixSelonQuantite(int $quantite, string $typePrix = 'auto'): float
  {
    if ($typePrix === 'auto') {
      $typePrix = ($this->a_gros && $quantite >= $this->seuil_gros)
        ? 'gros'
        : 'detail';
    }

    if ($typePrix === 'gros') {
      return (float) ($this->prix_vente_gros ?? $this->prix_vente_detail);
    }

    return (float) $this->prix_vente_detail;
  }

  /**
   * Type de prix qui s'applique pour une quantité donnée.
   */
  public function typePrixPour(int $quantite): string
  {
    return ($this->a_gros && $quantite >= $this->seuil_gros) ? 'gros' : 'detail';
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
        ->orWhere('code_barre', 'like', "%{$terme}%");
    });
  }

  public function scopeEnAlerte($query)
  {
    return $query->whereHas('stock', function ($q) {
      $q->whereColumn('stocks.quantite', '<=', 'produits.seuil_alerte');
    });
  }

  // ---------------------------------------------------------------
  // Accessors
  // ---------------------------------------------------------------
  public function getImageUrlAttribute(): ?string
  {
    return $this->image_path
      ? Storage::disk('public')->url($this->image_path)
      : null;
  }
}
