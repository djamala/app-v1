<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credit_transactions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->foreignId('client_id')->constrained();
            $table->foreignId('vente_id')->nullable()->constrained()->nullOnDelete();

            // Positif = crédit accordé (le client doit), Négatif = remboursement
            $table->decimal('montant', 12, 2);

            // 'achat_credit', 'remboursement', 'ajustement'
            $table->string('type');

            $table->enum('mode_paiement', ['espece', 'mobile_money', 'carte', 'virement'])->default('espece');

            $table->text('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->boolean('is_synced')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_transactions');
    }
};
