<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('nom');
            $table->string('telephone')->nullable();
            $table->string('adresse')->nullable();

            // Type de client : 'detail' ou 'gros'
            $table->string('type_client')->default('detail');

            // Solde live (mis à jour par les transactions de crédit)
            $table->decimal('solde_actuel', 12, 2)->default(0);

            $table->boolean('is_synced')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
