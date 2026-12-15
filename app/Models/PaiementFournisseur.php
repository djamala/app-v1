<?php

namespace App\Models;

use App\Services\GenerateurNumero;
use App\Services\GenerateurNumeroService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PaiementFournisseur extends Model
{
  protected $table = 'paiements_fournisseurs';

  protected $fillable = [
    'facture_fournisseur_id',
    'numero_paiement',
    'fournisseur_id',
    'user_id',
    'date_paiement',
    'montant',
    'moyen_paiement_id',   // ✅ remplace 'mode'
    'reference',
    'justificatif_path',
    'note',
  ];

  protected $casts = [
    'date_paiement' => 'date',
    'montant'       => 'float',
  ];

  protected static function booted(): void
  {
    static::creating(function (self $p) {
      $p->uuid ??= (string) Str::uuid();
      $p->numero_paiement ??= app(GenerateurNumeroService::class)->suivant('PAI');
    });

    // 🔒 Un paiement ne se supprime pas : il fait partie de l'historique comptable
    static::deleting(function (self $p) {
      throw new \DomainException(
        'Les paiements ne peuvent pas être supprimés. Annulez la facture associée.'
      );
    });
  }

  /* ============================================================
       RELATIONS
       ============================================================ */
  public function facture()
  {
    return $this->belongsTo(FactureFournisseur::class, 'facture_fournisseur_id');
  }

  public function user()
  {
    return $this->belongsTo(User::class);
  }

  public function moyenPaiement()
  {
    return $this->belongsTo(MoyenPaiement::class, 'moyen_paiement_id');
  }

  /* ============================================================
       SCOPES
       ============================================================ */
  public function scopeParMoyen($query, int $moyenId)
  {
    return $query->where('moyen_paiement_id', $moyenId);
  }

  public function scopeEntreDates($query, $debut, $fin)
  {
    return $query->whereBetween('date_paiement', [$debut, $fin]);
  }

  /* ============================================================
       HELPERS
       ============================================================ */
  public function estModifiable(): bool
  {
    // Un paiement est modifiable uniquement dans les 24h après création
    return $this->created_at->diffInHours(now()) < 24;
  }
}
