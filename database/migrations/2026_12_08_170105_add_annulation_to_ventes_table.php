<?php


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventes', function (Blueprint $table) {
            $table->timestamp('annulee_at')->nullable()->after('note');
            $table->foreignId('annulee_par')->nullable()->after('annulee_at')
                  ->constrained('users')->nullOnDelete();
            $table->text('motif_annulation')->nullable()->after('annulee_par');
        });
    }

    public function down(): void
    {
        Schema::table('ventes', function (Blueprint $table) {
            $table->dropForeign(['annulee_par']);
            $table->dropColumn(['annulee_at', 'annulee_par', 'motif_annulation']);
        });
    }
};