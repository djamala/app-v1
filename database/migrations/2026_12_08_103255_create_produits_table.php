<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produits', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            // Identification
            $table->string('nom');
            $table->string('code_barre')->nullable()->unique();
            // $table->string('categorie')->nullable();
            $table->string('reference')->nullable()->unique();

            // Prix d'achat
            $table->decimal('prix_achat', 12, 2);

            // Prix de vente détail
            $table->decimal('prix_vente_detail', 12, 2);

            // Prix de vente gros + seuil
            $table->decimal('prix_vente_gros', 12, 2)->nullable();
            $table->integer('seuil_gros')->default(10); // à partir de X unités → prix gros

            // Alertes
            $table->integer('seuil_alerte')->default(5);

            // Unité (pièce, kg, sac, carton...)
            // $table->string('unite')->default('pièce');

            // État
            $table->boolean('actif')->default(true);
            $table->boolean('is_synced')->default(false);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produits');
    }
};
