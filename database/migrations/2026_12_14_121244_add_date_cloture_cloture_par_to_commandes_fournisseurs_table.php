<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commandes_fournisseurs', function (Blueprint $table) {
            $table->timestamp('date_cloture')->nullable();
            $table->foreignId('cloture_par')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('commandes_fournisseurs', function (Blueprint $table) {
            $table->dropForeign(['cloture_par']);
            $table->dropColumn(['date_cloture', 'cloture_par']);
        });
    }
};