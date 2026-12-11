<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\CreditTransaction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ClientSeeder extends Seeder
{
    public function run(): void
    {
        $clients = [
            // -------------------------------------------------------
            // CLIENTS DÉTAIL (sans dette)
            // -------------------------------------------------------
            [
                'nom'         => 'Awa Diop',
                'telephone'   => '77 123 45 67',
                'adresse'     => 'Quartier Médina, Dakar',
                'type_client' => 'detail',
                'dette'       => 0,
            ],
            [
                'nom'         => 'Moussa Ndiaye',
                'telephone'   => '76 234 56 78',
                'adresse'     => 'Yoff, Dakar',
                'type_client' => 'detail',
                'dette'       => 0,
            ],
            [
                'nom'         => 'Fatou Sarr',
                'telephone'   => '78 345 67 89',
                'adresse'     => 'Parcelles Assainies, Dakar',
                'type_client' => 'detail',
                'dette'       => 0,
            ],
            [
                'nom'         => 'Ibrahima Fall',
                'telephone'   => '70 456 78 90',
                'adresse'     => 'Grand Yoff, Dakar',
                'type_client' => 'detail',
                'dette'       => 0,
            ],

            // -------------------------------------------------------
            // CLIENTS DÉTAIL AVEC DETTE
            // -------------------------------------------------------
            [
                'nom'         => 'Aminata Ba',
                'telephone'   => '77 567 89 01',
                'adresse'     => 'Ouakam, Dakar',
                'type_client' => 'detail',
                'dette'       => 7500, // doit 7 500 F
            ],
            [
                'nom'         => 'Cheikh Gueye',
                'telephone'   => '76 678 90 12',
                'adresse'     => 'Liberté 6, Dakar',
                'type_client' => 'detail',
                'dette'       => 12000,
            ],

            // -------------------------------------------------------
            // GROSSISTES (sans dette)
            // -------------------------------------------------------
            [
                'nom'         => 'Boutique Khadija',
                'telephone'   => '33 789 01 23',
                'adresse'     => 'Marché Sandaga, Dakar',
                'type_client' => 'gros',
                'dette'       => 0,
            ],
            [
                'nom'         => 'Alimentation Chez Ousmane',
                'telephone'   => '33 890 12 34',
                'adresse'     => 'Marché Tilène, Dakar',
                'type_client' => 'gros',
                'dette'       => 0,
            ],

            // -------------------------------------------------------
            // GROSSISTES AVEC DETTE IMPORTANTE
            // -------------------------------------------------------
            [
                'nom'         => 'Supérette Le Baobab',
                'telephone'   => '33 901 23 45',
                'adresse'     => 'Almadies, Dakar',
                'type_client' => 'gros',
                'dette'       => 85000,
            ],
            [
                'nom'         => 'Épicerie Serigne Fall',
                'telephone'   => '77 012 34 56',
                'adresse'     => 'Pikine, Dakar',
                'type_client' => 'gros',
                'dette'       => 45000,
            ],

            // -------------------------------------------------------
            // CLIENT SANS TÉLÉPHONE (cas particulier)
            // -------------------------------------------------------
            [
                'nom'         => 'Client de passage',
                'telephone'   => null,
                'adresse'     => null,
                'type_client' => 'detail',
                'dette'       => 0,
            ],
        ];

        foreach ($clients as $data) {
            $dette = $data['dette'];
            unset($data['dette']);

            $client = Client::create([
                'uuid'         => (string) Str::uuid(),
                'nom'          => $data['nom'],
                'telephone'    => $data['telephone'],
                'adresse'      => $data['adresse'],
                'type_client'  => $data['type_client'],
                'solde_actuel' => $dette, // solde live initialisé
                'is_synced'    => true,
            ]);

            // Si le client a une dette, on crée la transaction de crédit
            // correspondante pour que l'historique soit cohérent
            if ($dette > 0) {
                CreditTransaction::create([
                    'uuid'      => (string) Str::uuid(),
                    'client_id' => $client->id,
                    'vente_id'  => null, // dette initiale sans vente liée
                    'montant'   => $dette,
                    'type'      => 'achat_credit',
                    'note'      => 'Solde initial (reprise de dette)',
                    'user_id'   => null,
                    'is_synced' => true,
                ]);
            }
        }

        $this->command->info('✅ ' . count($clients) . ' clients créés.');
    }
}
