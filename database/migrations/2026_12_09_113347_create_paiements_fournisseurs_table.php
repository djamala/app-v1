<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paiements_fournisseurs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('commande_fournisseur_id')
                  ->nullable()
                  ->constrained('commandes_fournisseurs')
                  ->nullOnDelete();
            $table->foreignId('fournisseur_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->decimal('montant', 12, 2);       // toujours positif
            $table->string('mode_paiement')->nullable(); // 'especes', 'virement', 'cheque', 'mobile_money'
            $table->string('reference')->nullable();     // n° chèque, transaction...
            $table->text('note')->nullable();
            $table->date('date_paiement');

            $table->boolean('is_synced')->default(false);
            $table->timestamps();

            $table->index('date_paiement');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paiements_fournisseurs');
    }
};