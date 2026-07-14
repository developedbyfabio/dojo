<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profile', function (Blueprint $table) {
            // Modo de ajuda do aluno: 'facil' (padrão) mostra tags + exemplo; 'dificil' esconde.
            $table->string('mode', 10)->default('facil')->after('last_active_date');
        });
    }

    public function down(): void
    {
        Schema::table('profile', function (Blueprint $table) {
            $table->dropColumn('mode');
        });
    }
};
