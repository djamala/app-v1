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

      $table->foreignId('facture_fournisseur_id')
        ->constrained('factures_fournisseurs')
        ->cascadeOnDelete();
      $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

      $table->foreignId('fournisseur_id')
        ->nullable()
        ->constrained('fournisseurs')
        ->nullOnDelete();

      $table->foreignId('commande_fournisseur_id')
        ->nullable()
        ->constrained('commandes_fournisseurs')
        ->nullOnDelete();

      $table->date('date_paiement');
      $table->decimal('montant', 12, 2);

      $table->foreignId('moyen_paiement_id')
        ->nullable()
        ->constrained('moyens_paiement')
        ->nullOnDelete();

      $table->string('reference')->nullable();
      $table->string('justificatif_path')->nullable();
      $table->text('note')->nullable();

      $table->timestamps();

      $table->index('date_paiement');
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('paiements_fournisseurs');
  }
};
