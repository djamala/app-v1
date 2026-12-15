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
    Schema::create('receptions', function (Blueprint $table) {
      $table->id();
      $table->uuid('uuid')->unique();

      $table->string('numero_reception')->unique();
      $table->foreignId('commande_fournisseur_id')
        ->constrained('commandes_fournisseurs')
        ->cascadeOnDelete();
      $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

      $table->date('date_reception');

      // 'brouillon', 'validee', 'annulee'
      $table->string('statut')->default('brouillon');

      $table->text('note')->nullable();

      $table->timestamps();
      $table->softDeletes();

      $table->index('statut');
      $table->index('date_reception');
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('receptions');
  }
};
