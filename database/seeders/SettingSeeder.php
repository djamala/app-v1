<?php
namespace Database\Seeders;

use App\Models\MoyenPaiement;
use App\Models\ParametreImpression;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        // ===== Paramètres boutique =====
        $params = [
            'boutique.nom'       => ['Ma Boutique', 'string'],
            'boutique.adresse'   => ['Dakar, Sénégal', 'string'],
            'boutique.telephone' => ['77 000 00 00', 'string'],
            'boutique.email'     => ['contact@maboutique.sn', 'string'],
            'boutique.devise'    => ['XOF', 'string'],
            'boutique.if'        => ['', 'string'],
            'boutique.ninea'     => ['', 'string'],
            'boutique.site_web'  => ['', 'string'],
        ];

        foreach ($params as $key => [$value, $type]) {
            Setting::set($key, $value, $type, 'boutique');
        }

        // ===== Moyens de paiement =====
        $moyens = [
            ['Espèces', 'especes', 'ri:money-dollar-circle-line', false, 1],
            ['Wave', 'wave', 'ri:smartphone-line', true, 2],
            ['Orange Money', 'orange_money', 'ri:smartphone-line', true, 3],
            ['Free Money', 'free_money', 'ri:smartphone-line', true, 4],
            ['Virement', 'virement', 'ri:bank-line', true, 5],
            ['Chèque', 'cheque', 'ri:file-paper-line', true, 6],
        ];

        foreach ($moyens as [$nom, $code, $icone, $ref, $ordre]) {
            MoyenPaiement::firstOrCreate(
                ['code' => $code],
                [
                    'uuid'                 => (string) Str::uuid(),
                    'nom'                  => $nom,
                    'icone'                => $icone,
                    'actif'                => true,
                    'necessite_reference'  => $ref,
                    'ordre'                => $ordre,
                ]
            );
        }

        // ===== Paramètres d'impression =====
        foreach (['recu_vente', 'recu_remboursement', 'bon_commande'] as $doc) {
            ParametreImpression::pour($doc);
        }
    }
}