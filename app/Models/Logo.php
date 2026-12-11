<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Logo extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom',
        'chemin',
        'mime_type',
        'taille',
    ];

    protected $casts = [
        'taille' => 'integer',
    ];

    protected $appends = ['url'];

    /* ==============================================================
       ACCESSORS
       ============================================================== */

    public function getUrlAttribute(): ?string
    {
        return $this->chemin
            ? Storage::disk('public')->url($this->chemin)
            : null;
    }

    /* ==============================================================
       HELPERS STATIQUES
       ============================================================== */

    /**
     * Récupère un logo par son nom.
     */
    public static function parNom(string $nom): ?self
    {
        return static::where('nom', $nom)->first();
    }

    /**
     * URL directe d'un logo (ou null).
     */
    public static function urlDe(string $nom): ?string
    {
        return static::parNom($nom)?->url;
    }

    /**
     * Supprime le fichier physique et l'enregistrement.
     */
    public function supprimer(): void
    {
        if ($this->chemin && Storage::disk('public')->exists($this->chemin)) {
            Storage::disk('public')->delete($this->chemin);
        }
        $this->delete();
    }
}