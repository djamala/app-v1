<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ventes', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            // Numéro de reçu lisible (ex: V-20241208-0001)
            $table->string('numero_recu')->unique();

            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();

            // Type de vente : 'detail' ou 'gros'
            $table->string('type_vente')->default('detail');

            $table->decimal('total', 12, 2);
            $table->decimal('montant_paye', 12, 2)->default(0);
            $table->decimal('reste_a_payer', 12, 2)->default(0);

            // 'comptant', 'credit', 'partiel'
            $table->string('mode_paiement')->nullable();

            $table->text('note')->nullable();

            $table->boolean('is_synced')->default(false);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ventes');
    }
};
