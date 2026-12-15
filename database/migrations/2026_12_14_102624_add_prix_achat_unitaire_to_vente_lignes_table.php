<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vente_lignes', function (Blueprint $table) {
            // Prix d'achat figé au moment de la vente (pour calcul de marge fiable)
            $table->decimal('prix_achat_unitaire', 12, 2)->default(0)->after('prix_unitaire');

            // Marge unitaire calculée (prix_unitaire - prix_achat_unitaire)
            $table->decimal('marge_unitaire', 12, 2)->default(0)->after('sous_total');
        });
    }

    public function down(): void
    {
        Schema::table('vente_lignes', function (Blueprint $table) {
            $table->dropColumn(['prix_achat_unitaire', 'marge_unitaire']);
        });
    }
};