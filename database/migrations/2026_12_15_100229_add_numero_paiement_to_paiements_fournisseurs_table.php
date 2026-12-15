<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('paiements_fournisseurs', function (Blueprint $table) {
            $table->string('numero_paiement')->nullable()->after('id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('paiements_fournisseurs', function (Blueprint $table) {
            $table->dropColumn('numero_paiement');
        });
    }
};
