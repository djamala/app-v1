<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produits', function (Blueprint $table) {
            // Coût moyen pondéré (recalculé à chaque réception)
            $table->decimal('prix_achat_cmp', 12, 2)->nullable()->after('prix_achat');

            // Date du dernier changement de prix d'achat
            $table->timestamp('prix_achat_maj_at')->nullable()->after('prix_achat_cmp');
        });
    }

    public function down(): void
    {
        Schema::table('produits', function (Blueprint $table) {
            $table->dropColumn(['prix_achat_cmp', 'prix_achat_maj_at']);
        });
    }
};