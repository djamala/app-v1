<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mouvement_stocks', function (Blueprint $table) {
            $table->foreignId('commande_fournisseur_id')
                  ->nullable()
                  ->after('vente_id')
                  ->constrained('commandes_fournisseurs')
                  ->nullOnDelete();

            $table->foreignId('inventaire_id')
                  ->nullable()
                  ->after('commande_fournisseur_id')
                  ->constrained('inventaires')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('mouvement_stocks', function (Blueprint $table) {
            $table->dropForeign(['commande_fournisseur_id']);
            $table->dropForeign(['inventaire_id']);
            $table->dropColumn(['commande_fournisseur_id', 'inventaire_id']);
        });
    }
};