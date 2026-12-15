<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commande_fournisseur_lignes', function (Blueprint $table) {
            // Prix réellement facturé à la réception (peut différer du prix commandé)
            $table->decimal('prix_unitaire_reel', 12, 2)->nullable()->after('prix_unitaire');

            // Écart calculé (prix_unitaire_reel - prix_unitaire) * quantite_recue
            $table->decimal('ecart_prix', 12, 2)->default(0)->after('prix_unitaire_reel');

            // Sous-total réel (quantite_recue * prix_unitaire_reel)
            $table->decimal('sous_total_reel', 12, 2)->default(0)->after('sous_total');

            // Note sur l'écart (ex: "hausse fournisseur", "promo")
            $table->string('note_ecart')->nullable()->after('ecart_prix');
        });
    }

    public function down(): void
    {
        Schema::table('commande_fournisseur_lignes', function (Blueprint $table) {
            $table->dropColumn([
                'prix_unitaire_reel',
                'ecart_prix',
                'sous_total_reel',
                'note_ecart',
            ]);
        });
    }
};