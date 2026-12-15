<?php

namespace App\Services;

use App\Models\Reception;
use Illuminate\Support\Facades\DB;

class GenerateurNumeroReception
{
    /**
     * Génère un numéro de réception au format REC-YYYY-NNNN.
     * Ex: REC-2026-0001, REC-2026-0002, ...
     */
    public function suivant(): string
    {
        $annee = now()->year;
        $prefixe = "REC-{$annee}-";

        // 🔒 Lock pour éviter les collisions en cas de concurrence
        return DB::transaction(function () use ($prefixe) {
            $dernier = Reception::query()
                ->where('numero_reception', 'like', $prefixe . '%')
                ->lockForUpdate()
                ->orderByDesc('numero_reception')
                ->value('numero_reception');

            $numero = $dernier
                ? ((int) substr($dernier, strlen($prefixe))) + 1
                : 1;

            return $prefixe . str_pad($numero, 4, '0', STR_PAD_LEFT);
        });
    }
}