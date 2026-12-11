<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PaiementFournisseur extends Model
{
    use HasFactory;

    protected $table = 'paiements_fournisseurs';

    protected $fillable = [
        'uuid',
        'commande_fournisseur_id',
        'fournisseur_id',
        'user_id',
        'montant',
        'mode_paiement',
        'reference',
        'note',
        'date_paiement',
        'is_synced',
    ];

    protected $casts = [
        'montant'       => 'decimal:2',
        'date_paiement' => 'date',
        'is_synced'     => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (PaiementFournisseur $paiement) {
            if (empty($paiement->uuid)) {
                $paiement->uuid = (string) Str::uuid();
            }
        });
    }

    // ---------------------------------------------------------------
    // Relations
    // ---------------------------------------------------------------

    public function commande()
    {
        return $this->belongsTo(CommandeFournisseur::class, 'commande_fournisseur_id');
    }

    public function fournisseur()
    {
        return $this->belongsTo(Fournisseur::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // ---------------------------------------------------------------
    // Accesseurs
    // ---------------------------------------------------------------

    public function getLibelleModeAttribute(): string
    {
        return match ($this->mode_paiement) {
            'especes'      => 'Espèces',
            'virement'     => 'Virement',
            'cheque'       => 'Chèque',
            'mobile_money' => 'Mobile Money',
            default        => $this->mode_paiement ?? '—',
        };
    }

    // ---------------------------------------------------------------
    // Scopes
    // ---------------------------------------------------------------

    public function scopeEntreDates($query, $debut, $fin)
    {
        return $query->whereBetween('date_paiement', [$debut, $fin]);
    }
}