<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
  {
    Schema::create('factures_fournisseurs', function (Blueprint $table) {
      $table->id();
      $table->uuid('uuid')->unique();

      $table->string('numero_facture')->unique();
      $table->foreignId('fournisseur_id')->constrained()->cascadeOnDelete();
      $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

      $table->date('date_facture');
      $table->date('date_echeance')->nullable();

      $table->decimal('montant_ht', 12, 2)->default(0);
      $table->decimal('montant_tva', 12, 2)->default(0);
      $table->decimal('montant_ttc', 12, 2)->default(0);

      // 'brouillon', 'validee', 'partiellement_payee', 'payee', 'annulee'
      $table->string('statut')->default('brouillon');

      $table->string('fichier_path')->nullable();
      $table->text('note')->nullable();

      $table->timestamps();
      $table->softDeletes();

      $table->index('statut');
      $table->index('date_facture');
    });
  }

  public function down(): void
  {
    Schema::dropIfExists('factures_fournisseurs');
  }
};
