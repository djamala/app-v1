<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commandes_fournisseurs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('numero_commande')->unique(); // ex: CF-20241209-0001
            $table->foreignId('fournisseur_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            // Statut : 'brouillon', 'commandee', 'recue_partielle', 'recue', 'annulee'
            $table->string('statut')->default('brouillon');

            $table->date('date_commande');
            $table->date('date_livraison_prevue')->nullable();
            $table->date('date_livraison_reelle')->nullable();

            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('montant_paye', 12, 2)->default(0);
            $table->decimal('reste_a_payer', 12, 2)->default(0);

            $table->text('note')->nullable();
            $table->boolean('is_synced')->default(false);

            $table->timestamps();
            $table->softDeletes();

            $table->index('statut');
            $table->index('date_commande');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commandes_fournisseurs');
    }
};