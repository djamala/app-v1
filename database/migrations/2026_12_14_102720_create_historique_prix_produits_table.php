<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historique_prix_produits', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('produit_id')->constrained()->cascadeOnDelete();

            // Prix avant / après
            $table->decimal('prix_achat_avant', 12, 2);
            $table->decimal('prix_achat_apres', 12, 2);
            $table->decimal('variation', 12, 2); // apres - avant
            $table->decimal('variation_pct', 6, 2); // pourcentage

            // Source du changement
            // 'reception_commande', 'ajustement_manuel', 'inventaire', 'import'
            $table->string('source');

            // Référence optionnelle (commande fournisseur, inventaire...)
            $table->foreignId('commande_fournisseur_id')
                  ->nullable()
                  ->constrained('commandes_fournisseurs')
                  ->nullOnDelete();
            $table->foreignId('inventaire_id')
                  ->nullable()
                  ->constrained('inventaires')
                  ->nullOnDelete();

            $table->text('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->timestamps();

            $table->index(['produit_id', 'created_at']);
            $table->index('source');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historique_prix_produits');
    }
};