<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventaire_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventaire_id')->constrained()->cascadeOnDelete();
            $table->foreignId('produit_id')->constrained()->cascadeOnDelete();

            $table->integer('quantite_theorique'); // stock système au moment de l'inventaire
            $table->integer('quantite_physique');  // stock compté
            $table->integer('ecart');              // physique - theorique (peut être négatif)

            $table->decimal('prix_unitaire', 12, 2)->default(0); // prix d'achat pour valoriser l'écart
            $table->decimal('valeur_ecart', 12, 2)->default(0);  // ecart * prix_unitaire

            $table->text('note')->nullable();

            $table->timestamps();

            $table->unique(['inventaire_id', 'produit_id']); // 1 produit = 1 ligne par inventaire
            $table->index('produit_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventaire_lignes');
    }
};