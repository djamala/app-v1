<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  /**
   * Run the migrations.
   */
  public function up(): void
  {
    Schema::create('facture_receptions', function (Blueprint $table) {
      $table->id();
      $table->foreignId('facture_fournisseur_id')
        ->constrained('factures_fournisseurs')
        ->cascadeOnDelete();
      $table->foreignId('reception_id')
        ->constrained('receptions')
        ->cascadeOnDelete();
      $table->decimal('montant_affecte', 14, 2)->default(0);
      $table->timestamps();

      $table->unique(['facture_fournisseur_id', 'reception_id']);
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('facture_receptions');
  }
};
