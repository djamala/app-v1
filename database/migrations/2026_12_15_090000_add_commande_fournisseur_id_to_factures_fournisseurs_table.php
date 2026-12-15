<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('factures_fournisseurs', function (Blueprint $table) {
            $table->foreignId('commande_fournisseur_id')
                  ->nullable()
                  ->after('fournisseur_id')
                  ->constrained('commandes_fournisseurs')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('factures_fournisseurs', function (Blueprint $table) {
            $table->dropForeign(['commande_fournisseur_id']);
            $table->dropColumn('commande_fournisseur_id');
        });
    }
};