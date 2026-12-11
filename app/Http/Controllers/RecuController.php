<?php

namespace App\Http\Controllers;

use App\Models\Vente;
use App\Services\RecuService;

class RecuController extends Controller
{
    public function __construct(
        private RecuService $recuService
    ) {}

    /**
     * Affiche le reçu dans le navigateur (PDF).
     */
    public function afficher(Vente $vente)
    {
        return $this->recuService->afficher($vente);
    }

    /**
     * Télécharge le reçu (PDF).
     */
    public function telecharger(Vente $vente)
    {
        return $this->recuService->telecharger($vente);
    }

    /**
     * Affiche le reçu en HTML (pour impression navigateur directe).
     */
    public function html(Vente $vente)
    {
        return response($this->recuService->html($vente))
            ->header('Content-Type', 'text/html');
    }
}