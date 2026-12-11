<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
  {
    Schema::table('credit_transactions', function (Blueprint $table) {
      $table->foreignId('moyen_paiement_id')
        ->nullable()
        ->after('type')
        ->constrained('moyens_paiement')   // adapte le nom de ta table
        ->nullOnDelete();

      $table->dropColumn('mode_paiement');
    });
  }

  public function down(): void
  {
    Schema::table('credit_transactions', function (Blueprint $table) {
      $table->enum('mode_paiement', ['espece', 'mobile_money', 'carte', 'virement'])
        ->default('espece');

      $table->dropConstrainedForeignId('moyen_paiement_id');
    });
  }
};
