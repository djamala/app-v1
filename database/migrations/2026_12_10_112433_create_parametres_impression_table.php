<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parametres_impression', function (Blueprint $table) {
            $table->id();
            $table->string('nom_document');                 // 'recu_vente', 'recu_remboursement', 'bon_commande'
            $table->string('largeur_papier')->default('80mm'); // '58mm', '80mm', 'a4'
            $table->integer('marge_gauche')->default(0);
            $table->integer('marge_droite')->default(0);
            $table->integer('marge_haut')->default(0);
            $table->integer('marge_bas')->default(0);
            $table->boolean('afficher_logo')->default(false);
            $table->boolean('afficher_nom_boutique')->default(true);
            $table->boolean('afficher_adresse')->default(true);
            $table->boolean('afficher_telephone')->default(true);
            $table->boolean('afficher_numero_recu')->default(true);
            $table->boolean('afficher_vendeur')->default(true);
            $table->boolean('afficher_client')->default(true);
            $table->boolean('afficher_qr_code')->default(false);
            $table->text('pied_de_page')->nullable();       // message personnalisé
            $table->timestamps();

            $table->unique('nom_document');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parametres_impression');
    }
};