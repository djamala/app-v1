<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
    ];

    protected $casts = [
        'value' => 'string',
    ];

    /* ==============================================================
       CACHE
       ============================================================== */
    protected static string $cacheKey = 'settings.all';
    protected static int $cacheTtl = 3600; // 1 heure

    /* ==============================================================
       HELPERS STATIQUES
       ============================================================== */

    /**
     * Récupère une valeur de paramètre.
     *
     * Setting::get('boutique.nom')
     * Setting::get('boutique.devise', 'XOF')
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $all = static::allCached();
        $raw = $all[$key] ?? null;

        if ($raw === null) {
            return $default;
        }

        return static::castValue($raw['value'], $raw['type']);
    }

    /**
     * Définit une valeur de paramètre (crée ou met à jour).
     *
     * Setting::set('boutique.nom', 'Ma Boutique')
     * Setting::set('boutique.devise', 'XOF', 'string', 'boutique')
     */
    public static function set(
        string $key,
        mixed $value,
        string $type = 'string',
        string $group = 'general'
    ): void {
        static::updateOrCreate(
            ['key' => $key],
            [
                'value' => static::serializeValue($value, $type),
                'type'  => $type,
                'group' => $group,
            ]
        );

        static::clearCache();
    }

    /**
     * Récupère tous les paramètres d'un groupe.
     *
     * Setting::group('boutique') → ['nom' => '...', 'adresse' => '...']
     */
    public static function group(string $group): array
    {
        $all = static::allCached();
        $result = [];

        foreach ($all as $key => $data) {
            if ($data['group'] === $group) {
                $shortKey = str_contains($key, '.')
                    ? substr($key, strpos($key, '.') + 1)
                    : $key;
                $result[$shortKey] = static::castValue($data['value'], $data['type']);
            }
        }

        return $result;
    }

    /**
     * Supprime un paramètre.
     */
    public static function forget(string $key): void
    {
        static::where('key', $key)->delete();
        static::clearCache();
    }

    /**
     * Vide le cache.
     */
    public static function clearCache(): void
    {
        Cache::forget(static::$cacheKey);
    }

    /* ==============================================================
       INTERNES
       ============================================================== */

    /**
     * Charge tous les paramètres (avec cache).
     */
    protected static function allCached(): array
    {
        return Cache::remember(static::$cacheKey, static::$cacheTtl, function () {
            return static::query()
                ->get(['key', 'value', 'type', 'group'])
                ->keyBy('key')
                ->map(fn ($s) => [
                    'value' => $s->value,
                    'type'  => $s->type,
                    'group' => $s->group,
                ])
                ->toArray();
        });
    }

    /**
     * Convertit la valeur selon son type.
     */
    protected static function castValue(?string $value, string $type): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'integer' => (int) $value,
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'json'    => json_decode($value, true),
            'text'    => (string) $value,
            default   => (string) $value,
        };
    }

    /**
     * Sérialise la valeur pour stockage.
     */
    protected static function serializeValue(mixed $value, string $type): ?string
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'json'    => json_encode($value),
            'boolean' => $value ? '1' : '0',
            default   => (string) $value,
        };
    }

    /**
     * Recharge le cache après sauvegarde/suppression.
     */
    protected static function booted(): void
    {
        static::saved(fn () => static::clearCache());
        static::deleted(fn () => static::clearCache());
    }
}