<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MouvementStock extends Model
{
  use HasFactory;

  protected $fillable = [
    'uuid',
    'produit_id',
    'type',
    'quantite',
    'quantite_avant',
    'quantite_apres',
    'inventaire_id',
    'commande_fournisseur_id',
    'reference',
    'vente_id',
    'motif',
    'user_id',
    'is_synced',
  ];

  protected $casts = [
    'quantite'       => 'integer',
    'quantite_avant' => 'integer',
    'quantite_apres' => 'integer',
    'is_synced'      => 'boolean',
  ];

  protected static function booted(): void
  {
    static::creating(function (MouvementStock $mouvement) {
      if (empty($mouvement->uuid)) {
        $mouvement->uuid = (string) Str::uuid();
      }
    });
  }

  // ---------------------------------------------------------------
  // Relations
  // ---------------------------------------------------------------

  public function produit()
  {
    return $this->belongsTo(Produit::class);
  }

  public function vente()
  {
    return $this->belongsTo(Vente::class);
  }

  public function user()
  {
    return $this->belongsTo(User::class);
  }

  public function commandeFournisseur()
  {
    return $this->belongsTo(CommandeFournisseur::class, 'commande_fournisseur_id');
  }

  public function inventaire()
  {
    return $this->belongsTo(Inventaire::class);
  }

    // ---------------------------------------------------------------
    // Accesseurs
    // ---------------------------------------------------------------

  /**
   * Sens du mouvement : +1 pour une entrée, -1 pour une sortie.
   */
  public function getSensAttribute(): int
  {
    return in_array($this->type, ['entree', 'retour', 'ajustement_positif']) ? 1 : -1;
  }

  public function getEstEntreeAttribute(): bool
  {
    return $this->sens === 1;
  }

  // ---------------------------------------------------------------
  // Scopes
  // ---------------------------------------------------------------

  public function scopeEntrees($query)
  {
    return $query->whereIn('type', ['entree', 'retour', 'ajustement_positif']);
  }

  public function scopeSorties($query)
  {
    return $query->whereIn('type', ['sortie', 'vente', 'ajustement']);
  }

  public function scopeVentes($query)
  {
    return $query->where('type', 'vente');
  }

  public function scopeSource($query, string $source)
  {
      return match ($source) {
          'vente'                => $query->whereNotNull('vente_id'),
          'commande_fournisseur' => $query->whereNotNull('commande_fournisseur_id'),
          'inventaire'           => $query->whereNotNull('inventaire_id'),
          'manuel'               => $query->whereNull('vente_id')
                                            ->whereNull('commande_fournisseur_id')
                                            ->whereNull('inventaire_id'),
          default                => $query,
      };
  }

  public function getSourceTypeAttribute(): ?string
  {
    return match (true) {
      !is_null($this->vente_id)                => 'vente',
      !is_null($this->commande_fournisseur_id) => 'commande_fournisseur',
      !is_null($this->inventaire_id)           => 'inventaire',
      default                                  => null, // ajustement manuel
    };
  }

  public function getSourceLibelleAttribute(): string
  {
    return match ($this->source_type) {
      'vente'                => 'Vente',
      'commande_fournisseur' => 'Commande fournisseur',
      'inventaire'           => 'Inventaire',
      default                => 'Manuel',
    };
  }

  public function getSourceReferenceAttribute(): ?string
  {
    return match ($this->source_type) {
      'vente'                => $this->vente?->numero_recu,
      'commande_fournisseur' => $this->commandeFournisseur?->numero_commande,
      'inventaire'           => $this->inventaire?->reference,
      default                => $this->reference,
    };
  }

  public function getSourceUrlAttribute(): ?string
  {
    return match ($this->source_type) {
      'vente'                => $this->vente ? route('ventes.show', $this->vente) : null,
      'commande_fournisseur' => $this->commandeFournisseur ? route('commandes.show', $this->commandeFournisseur) : null,
      'inventaire'           => $this->inventaire ? route('inventaires.show', $this->inventaire) : null,
      default                => null,
    };
  }
}
