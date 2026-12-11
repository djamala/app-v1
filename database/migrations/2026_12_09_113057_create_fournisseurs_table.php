<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fournisseurs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('nom');
            $table->string('contact')->nullable();       // nom du contact
            $table->string('telephone')->nullable();
            $table->string('email')->nullable();
            $table->string('adresse')->nullable();
            $table->text('note')->nullable();
            $table->boolean('actif')->default(true);
            $table->boolean('is_synced')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index('nom');
            $table->index('telephone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fournisseurs');
    }
};