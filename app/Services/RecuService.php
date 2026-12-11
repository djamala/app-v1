<?php

namespace App\Services;

use App\Models\Logo;
use App\Models\ParametreImpression;
use App\Models\Setting;
use App\Models\Vente;
use Barryvdh\DomPDF\Facade\Pdf;

class RecuService
{
    /**
     * Génère le PDF d'un reçu de vente.
     */
    public function genererPdf(Vente $vente)
    {
        $vente->load(['lignes.produit', 'client', 'user']);

        $parametres = ParametreImpression::pour('recu_vente');

        return Pdf::loadView('recus.vente', [
            'vente'       => $vente,
            'boutique'    => Setting::group('boutique'),
            'parametres'  => $parametres,
            'logo'        => Logo::urlDe('logo_principal'),
            'largeurPx'   => $parametres->largeur_px,
        ])->setPaper($this->formatPapier($parametres), 'portrait');
    }

    /**
     * Télécharge le PDF.
     */
    public function telecharger(Vente $vente)
    {
        return $this->genererPdf($vente)
            ->download("recu-{$vente->numero_recu}.pdf");
    }

    /**
     * Affiche le PDF dans le navigateur.
     */
    public function afficher(Vente $vente)
    {
        return $this->genererPdf($vente)
            ->stream("recu-{$vente->numero_recu}.pdf");
    }

    /**
     * Génère le HTML du reçu (pour impression navigateur / ESC-POS).
     */
    public function html(Vente $vente): string
    {
        $vente->load(['lignes.produit', 'client', 'user']);

        $parametres = ParametreImpression::pour('recu_vente');

        return view('recus.vente', [
            'vente'       => $vente,
            'boutique'    => Setting::group('boutique'),
            'parametres'  => $parametres,
            'logo'        => Logo::urlDe('logo_principal'),
            'largeurPx'   => $parametres->largeur_px,
        ])->render();
    }

    /**
     * Convertit la largeur papier en format DomPDF.
     */
    private function formatPapier(ParametreImpression $parametres): string|array
    {
        return match ($parametres->largeur_papier) {
            '58mm' => [0, 0, 164, 600],   // points (58mm ≈ 164pt)
            '80mm' => [0, 0, 226, 800],   // points (80mm ≈ 226pt)
            'a4'   => 'a4',
            default => [0, 0, 226, 800],
        };
    }
}