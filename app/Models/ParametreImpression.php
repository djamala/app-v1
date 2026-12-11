<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ParametreImpression extends Model
{
    use HasFactory;

    protected $table = 'parametres_impression';

    protected $fillable = [
        'nom_document',
        'largeur_papier',
        'marge_gauche',
        'marge_droite',
        'marge_haut',
        'marge_bas',
        'afficher_logo',
        'afficher_nom_boutique',
        'afficher_adresse',
        'afficher_telephone',
        'afficher_numero_recu',
        'afficher_vendeur',
        'afficher_client',
        'afficher_qr_code',
        'pied_de_page',
    ];

    protected $casts = [
        'marge_gauche'            => 'integer',
        'marge_droite'            => 'integer',
        'marge_haut'              => 'integer',
        'marge_bas'               => 'integer',
        'afficher_logo'           => 'boolean',
        'afficher_nom_boutique'   => 'boolean',
        'afficher_adresse'        => 'boolean',
        'afficher_telephone'      => 'boolean',
        'afficher_numero_recu'    => 'boolean',
        'afficher_vendeur'        => 'boolean',
        'afficher_client'         => 'boolean',
        'afficher_qr_code'        => 'boolean',
    ];

    /* ==============================================================
       HELPERS STATIQUES
       ============================================================== */

    /**
     * Récupère la config d'un document, ou crée une config par défaut.
     *
     * ParametreImpression::pour('recu_vente')
     */
    public static function pour(string $nomDocument): self
    {
        return static::firstOrCreate(
            ['nom_document' => $nomDocument],
            static::defaults($nomDocument)
        );
    }

    /**
     * Valeurs par défaut pour un nouveau document.
     */
    public static function defaults(string $nomDocument): array
    {
        return [
            'nom_document'          => $nomDocument,
            'largeur_papier'        => '80mm',
            'marge_gauche'          => 0,
            'marge_droite'          => 0,
            'marge_haut'            => 0,
            'marge_bas'             => 0,
            'afficher_logo'         => false,
            'afficher_nom_boutique' => true,
            'afficher_adresse'      => true,
            'afficher_telephone'    => true,
            'afficher_numero_recu'  => true,
            'afficher_vendeur'      => true,
            'afficher_client'       => true,
            'afficher_qr_code'      => false,
            'pied_de_page'          => 'Merci de votre visite !',
        ];
    }

    /* ==============================================================
       ACCESSORS
       ============================================================== */

    /**
     * Largeur en pixels (pour le CSS d'impression).
     */
    public function getLargeurPxAttribute(): int
    {
        return match ($this->largeur_papier) {
            '58mm' => 220,
            '80mm' => 300,
            'a4'   => 794,
            default => 300,
        };
    }
}