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
    Schema::table('ventes', function (Blueprint $table) {
      $table->unsignedBigInteger('moyen_paiement_id')->nullable();
      $table->foreign('moyen_paiement_id')->references('id')->on('moyens_paiement');
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::table('ventes', function (Blueprint $table) {
      $table->dropForeign('ventes_moyen_paiement_id_foreign');
      $table->dropColumn('moyen_paiement_id');
    });
  }
};
