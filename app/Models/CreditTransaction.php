<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CreditTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'client_id',
        'vente_id',
        'mode_paiement',
        'montant',
        'type',
        'note',
        'user_id',
        'is_synced',
    ];

    protected $casts = [
        'montant'   => 'decimal:2',
        'is_synced' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (CreditTransaction $transaction) {
            if (empty($transaction->uuid)) {
                $transaction->uuid = (string) Str::uuid();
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

    public function vente()
    {
        return $this->belongsTo(Vente::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // ---------------------------------------------------------------
    // Accesseurs
    // ---------------------------------------------------------------

    /**
     * Le montant augmente-t-il la dette du client ?
     */
    public function getAugmenteDetteAttribute(): bool
    {
        return $this->montant > 0;
    }

    /**
     * Libellé lisible du type.
     */
    public function getLibelleTypeAttribute(): string
    {
        return match ($this->type) {
            'achat_credit'  => 'Achat à crédit',
            'remboursement' => 'Remboursement',
            'ajustement'    => 'Ajustement',
            default         => $this->type,
        };
    }

    // ---------------------------------------------------------------
    // Scopes
    // ---------------------------------------------------------------

    public function scopeCredits($query)
    {
        return $query->where('type', 'achat_credit');
    }

    public function scopeRemboursements($query)
    {
        return $query->where('type', 'remboursement');
    }

    public function scopeEntreDates($query, $debut, $fin)
    {
        return $query->whereBetween('created_at', [$debut, $fin]);
    }
}
