<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Client extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'nom',
        'telephone',
        'adresse',
        'type_client',
        'solde_actuel',
        'is_synced',
    ];

    protected $casts = [
        'solde_actuel' => 'decimal:2',
        'is_synced'    => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Client $client) {
            if (empty($client->uuid)) {
                $client->uuid = (string) Str::uuid();
            }
        });
    }

    // ---------------------------------------------------------------
    // Relations
    // ---------------------------------------------------------------

    public function ventes()
    {
        return $this->hasMany(Vente::class);
    }

    public function creditTransactions()
    {
        return $this->hasMany(CreditTransaction::class);
    }

    // ---------------------------------------------------------------
    // Accesseurs
    // ---------------------------------------------------------------

    /**
     * Le client doit-il de l'argent ?
     */
    public function getADetteAttribute(): bool
    {
        return $this->solde_actuel > 0;
    }

    /**
     * Est-ce un client grossiste ?
     */
    public function getEstGrossisteAttribute(): bool
    {
        return $this->type_client === 'gros';
    }

    // ---------------------------------------------------------------
    // Scopes
    // ---------------------------------------------------------------

    public function scopeAvecDette($query)
    {
        return $query->where('solde_actuel', '>', 0);
    }

    public function scopeSansDette($query)
    {
        return $query->where('solde_actuel', '<=', 0);
    }

    public function scopeGrossistes($query)
    {
        return $query->where('type_client', 'gros');
    }

    public function scopeRecherche($query, string $terme)
    {
        return $query->where(function ($q) use ($terme) {
            $q->where('nom', 'like', "%{$terme}%")
              ->orWhere('telephone', 'like', "%{$terme}%");
        });
    }
}
