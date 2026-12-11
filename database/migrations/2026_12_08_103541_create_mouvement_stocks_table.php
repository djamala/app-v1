<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mouvement_stocks', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->foreignId('produit_id')->constrained();

            // 'entree', 'sortie', 'vente', 'ajustement', 'retour'
            $table->string('type');

            $table->integer('quantite');

            // Snapshots pour l'audit
            $table->integer('quantite_avant');
            $table->integer('quantite_apres');

            $table->string('reference')->nullable();
            $table->foreignId('vente_id')->nullable()->constrained()->nullOnDelete();
            $table->text('motif')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->boolean('is_synced')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mouvement_stocks');
    }
};
