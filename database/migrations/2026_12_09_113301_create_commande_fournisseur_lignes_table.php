<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commande_fournisseur_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('commande_fournisseur_id')
                  ->constrained('commandes_fournisseurs')
                  ->cascadeOnDelete();
            $table->foreignId('produit_id')->constrained()->cascadeOnDelete();

            $table->integer('quantite_commandee');
            $table->integer('quantite_recue')->default(0);

            $table->decimal('prix_unitaire', 12, 2);
            $table->decimal('sous_total', 12, 2);

            $table->timestamps();

            // ✅ Nom d'index raccourci (≤ 64 caractères)
            $table->index(
                ['commande_fournisseur_id', 'produit_id'],
                'cf_lignes_commande_produit_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commande_fournisseur_lignes');
    }
};