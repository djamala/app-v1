<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('logos', function (Blueprint $table) {
            $table->id();
            $table->string('nom');                    // 'logo_principal', 'favicon'
            $table->string('chemin');                 // 'logos/xxx.png'
            $table->string('mime_type')->nullable();
            $table->integer('taille')->nullable();    // en octets
            $table->timestamps();

            $table->unique('nom');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('logos');
    }
};