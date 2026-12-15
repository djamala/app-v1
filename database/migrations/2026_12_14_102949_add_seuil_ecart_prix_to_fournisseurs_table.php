<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fournisseurs', function (Blueprint $table) {
            // Seuil d'alerte en % (ex: 10 = alerte si écart > 10%)
            $table->decimal('seuil_ecart_prix', 5, 2)->default(10)->after('actif');
        });
    }

    public function down(): void
    {
        Schema::table('fournisseurs', function (Blueprint $table) {
            $table->dropColumn('seuil_ecart_prix');
        });
    }
};