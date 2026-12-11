<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vente_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vente_id')->constrained()->cascadeOnDelete();
            $table->foreignId('produit_id')->constrained();

            $table->integer('quantite');

            // Type de prix appliqué sur cette ligne : 'detail' ou 'gros'
            $table->string('type_prix')->default('detail');

            $table->decimal('prix_unitaire', 12, 2);
            $table->decimal('sous_total', 12, 2);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vente_lignes');
    }
};
