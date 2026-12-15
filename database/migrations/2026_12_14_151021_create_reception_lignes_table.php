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
    Schema::create('reception_lignes', function (Blueprint $table) {
      $table->id();

      $table->foreignId('reception_id')
        ->constrained('receptions')
        ->cascadeOnDelete();
      $table->foreignId('commande_fournisseur_ligne_id')
        ->constrained('commande_fournisseur_lignes')
        ->cascadeOnDelete();

      $table->integer('quantite_recue');
      $table->integer('quantite_restante_avant'); // snapshot avant réception

      $table->decimal('prix_unitaire_reel', 12, 2);
      $table->decimal('ecart_prix', 12, 2)->default(0); // (prix_reel - prix_commande) * quantite
      $table->decimal('sous_total', 12, 2);

      $table->string('note_ecart')->nullable();

      $table->timestamps();

      $table->index(['reception_id', 'commande_fournisseur_ligne_id'], 'recep_lignes_recep_cmd_ligne_idx');
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('reception_lignes');
  }
};
