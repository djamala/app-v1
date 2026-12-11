<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('moyens_paiement', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('nom');                     // 'Espèces', 'Wave', 'Orange Money'...
            $table->string('code')->unique();          // 'especes', 'wave', 'orange_money'
            $table->string('icone')->nullable();       // icône remixicon
            $table->boolean('actif')->default(true);
            $table->boolean('necessite_reference')->default(false); // n° transaction obligatoire ?
            $table->integer('ordre')->default(0);      // ordre d'affichage
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index('actif');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moyens_paiement');
    }
};