<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();          // ex: 'boutique.nom', 'boutique.adresse'
            $table->text('value')->nullable();         // valeur sérialisée (string, json...)
            $table->string('type')->default('string'); // 'string', 'text', 'json', 'boolean', 'integer'
            $table->string('group')->default('general'); // 'boutique', 'general', 'impression'
            $table->timestamps();

            $table->index('group');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};