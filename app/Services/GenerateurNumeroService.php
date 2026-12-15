<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class GenerateurNumeroService
{
    /**
     * Génère un numéro séquentiel au format {PREFIXE}-{ANNEE}-{NNNN}.
     *
     * Exemples :
     *   GenerateurNumero::suivant('REC')  → REC-2026-0001
     *   GenerateurNumero::suivant('PAI')  → PAI-2026-0001
     *   GenerateurNumero::suivant('FAC')  → FAC-2026-0001
     */
    public function suivant(string $prefixe, ?int $annee = null, int $longueur = 4): string
    {
        $prefixe = strtoupper(trim($prefixe));
        $annee ??= (int) now()->year;

        if ($prefixe === '') {
            throw new \InvalidArgumentException('Le préfixe ne peut pas être vide.');
        }

        $cle = sprintf('%s:%d', strtolower($prefixe), $annee);

        $executer = function () use ($cle) {
            DB::table('sequences')->upsert(
                [
                    'nom'        => $cle,
                    'valeur'     => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                ['nom'],
                [
                    'valeur'     => DB::raw('valeur + 1'),
                    'updated_at' => now(),
                ]
            );

            return (int) DB::table('sequences')
                ->where('nom', $cle)
                ->value('valeur');
        };

        // Éviter un savepoint inutile si on est déjà dans une transaction
        $valeur = DB::transactionLevel() > 0
            ? $executer()
            : DB::transaction($executer);

        return sprintf('%s-%d-%s', $prefixe, $annee, str_pad($valeur, $longueur, '0', STR_PAD_LEFT));
    }

    /**
     * Génère plusieurs numéros d'un coup.
     *
     * @return string[]
     */
    public function plusieurs(string $prefixe, int $nombre, ?int $annee = null, int $longueur = 4): array
    {
        if ($nombre < 1) {
            throw new \InvalidArgumentException('Le nombre doit être au moins 1.');
        }

        $prefixe = strtoupper(trim($prefixe));
        $annee ??= (int) now()->year;

        $executer = function () use ($prefixe, $nombre, $annee, $longueur) {
            $cle = sprintf('%s:%d', strtolower($prefixe), $annee);

            $debut = (int) (DB::table('sequences')->where('nom', $cle)->value('valeur') ?? 0);
            $fin   = $debut + $nombre;

            DB::table('sequences')->updateOrInsert(
                ['nom' => $cle],
                [
                    'valeur'     => $fin,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            $numeros = [];
            for ($i = $debut + 1; $i <= $fin; $i++) {
                $numeros[] = sprintf('%s-%d-%s', $prefixe, $annee, str_pad($i, $longueur, '0', STR_PAD_LEFT));
            }

            return $numeros;
        };

        return DB::transactionLevel() > 0
            ? $executer()
            : DB::transaction($executer);
    }

    /**
     * Vérifie qu'un numéro existe déjà.
     */
    public function existe(string $prefixe, int $valeur, ?int $annee = null): bool
    {
        $prefixe = strtoupper(trim($prefixe));
        $annee ??= (int) now()->year;
        $cle = sprintf('%s:%d', strtolower($prefixe), $annee);

        return DB::table('sequences')
            ->where('nom', $cle)
            ->where('valeur', '>=', $valeur)
            ->exists();
    }

    /**
     * Réinitialise une séquence (⚠️ usage déconseillé en production).
     */
    public function reinitialiser(string $prefixe, ?int $annee = null): void
    {
        $prefixe = strtoupper(trim($prefixe));
        $annee ??= (int) now()->year;
        $cle = sprintf('%s:%d', strtolower($prefixe), $annee);

        DB::table('sequences')->where('nom', $cle)->delete();
    }

    /**
     * Retourne la valeur courante d'une séquence (sans l'incrémenter).
     */
    public function courante(string $prefixe, ?int $annee = null): int
    {
        $prefixe = strtoupper(trim($prefixe));
        $annee ??= (int) now()->year;
        $cle = sprintf('%s:%d', strtolower($prefixe), $annee);

        return (int) (DB::table('sequences')->where('nom', $cle)->value('valeur') ?? 0);
    }
}