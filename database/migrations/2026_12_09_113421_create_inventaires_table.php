<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventaires', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('reference')->unique(); // ex: INV-20241209-0001

            // Statut : 'brouillon', 'en_cours', 'valide', 'annule'
            $table->string('statut')->default('brouillon');

            $table->date('date_inventaire');
            $table->timestamp('date_validation')->nullable();

            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();          // créateur
            $table->foreignId('valide_par')->nullable()->constrained('users')->nullOnDelete(); // validateur

            // Totaux calculés à la validation
            $table->integer('nb_produits')->default(0);
            $table->integer('nb_ecarts')->default(0);          // produits avec écart
            $table->decimal('valeur_ecart', 12, 2)->default(0); // valeur financière de l'écart

            $table->text('note')->nullable();
            $table->boolean('is_synced')->default(false);

            $table->timestamps();
            $table->softDeletes();

            $table->index('statut');
            $table->index('date_inventaire');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventaires');
    }
};