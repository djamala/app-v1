<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class FactureFournisseur extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUTS_NON_COMPTABILISES = ['brouillon', 'annulee'];

    public const STATUTS_COMPTABILISES = ['validee', 'partiellement_payee', 'payee'];
    protected $table = 'factures_fournisseurs';

    protected $fillable = [
        'uuid',
        'numero_facture',
        'reference',
        'fournisseur_id',
        'commande_fournisseur_id',
        'user_id',
        'date_facture',
        'date_echeance',
        'montant_ht',
        'montant_tva',
        'montant_ttc',
        'statut',
        'fichier_path',
        'note',
    ];

    protected $casts = [
        'date_facture'  => 'date',
        'date_echeance' => 'date',
        'montant_ht'    => 'decimal:2',
        'montant_tva'   => 'decimal:2',
        'montant_ttc'   => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $f) {
            $f->uuid ??= (string) Str::uuid();
            $f->reference ??= app(\App\Services\GenerateurNumeroService::class)->suivant('FAC');
            $f->statut ??= 'brouillon';
        });

        static::saving(function (self $f) {
            // TTC = HT + TVA (toujours cohérent)
            $f->montant_ttc = (float) $f->montant_ht + (float) $f->montant_tva;

            // ⚠️ NE PAS écrire reste_a_payer (colonne inexistante)
            // Le reste est calculé par l'accesseur getResteAPayerAttribute()
        });
    }

    /* ============================================================
       RELATIONS
       ============================================================ */

    public function fournisseur()
    {
        return $this->belongsTo(Fournisseur::class);
    }

    public function commande()
    {
        return $this->belongsTo(CommandeFournisseur::class, 'commande_fournisseur_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function receptions()
    {
        return $this->belongsToMany(
            Reception::class,
            'facture_receptions',
            'facture_fournisseur_id',
            'reception_id'
        )
            ->withPivot('montant_affecte')
            ->withTimestamps();
    }

    public function paiements()
    {
        return $this->hasMany(PaiementFournisseur::class, 'facture_fournisseur_id');
    }

    /* ============================================================
       SCOPES
       ============================================================ */

    public function scopeBrouillon($q)
    {
        return $q->where('statut', 'brouillon');
    }

    public function scopeValidees($q)
    {
        return $q->where('statut', 'validee');
    }

    public function scopeNonSoldees($q)
    {
        return $q->whereIn('statut', ['brouillon', 'validee', 'partiellement_payee'])
                 ->where('statut', '!=', 'annulee');
    }

    public function scopeEnRetard($q)
    {
        return $q->where('statut', '!=', 'annulee')
                 ->where('statut', '!=', 'payee')
                 ->whereDate('date_echeance', '<', now());
    }

    /* ============================================================
       ACCESSORS — calculés, pas en colonne
       ============================================================ */

    /**
     * Montant total payé (somme des paiements).
     */
    public function getMontantPayeAttribute(): float
    {
        // Éviter une requête si déjà chargé via withSum
        if (array_key_exists('paiements_sum_montant', $this->attributes)) {
            return (float) $this->attributes['paiements_sum_montant'];
        }

        return (float) $this->paiements()->sum('montant');
    }

    /**
     * Reste à payer.
     */
    public function getResteAPayerAttribute(): float
    {
        return max(0, (float) $this->montant_ttc - $this->montant_paye);
    }

    /**
     * La facture est-elle entièrement payée ?
     */
    public function getEstPayeeAttribute(): bool
    {
        return $this->reste_a_payer <= 0.01
            && (float) $this->montant_ttc > 0;
    }

    /**
     * Montant total couvert par les réceptions rattachées.
     */
    public function getMontantReceptionsAttribute(): float
    {
        // Somme des sous_totaux des lignes de réception liées
        return (float) $this->receptions()
            ->with('lignes')
            ->get()
            ->flatMap->lignes
            ->sum('sous_total');
    }

    /* ============================================================
       HELPERS
       ============================================================ */

    public function estPayee(): bool
    {
        return $this->est_payee;
    }

    public function estEnRetard(): bool
    {
        return $this->date_echeance
            && $this->date_echeance->isPast()
            && ! in_array($this->statut, ['payee', 'annulee'])
            && $this->reste_a_payer > 0;
    }

    public function estAnnulee(): bool
    {
        return $this->statut === 'annulee';
    }
}
