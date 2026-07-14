<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            // Resultado esperado para exercícios do tipo sql_query (lista de linhas).
            $table->json('expected_result')->nullable()->after('test_cases');
            // Se a ordem das linhas importa na comparação (default: importa).
            $table->boolean('result_ordered')->default(true)->after('expected_result');
        });
    }

    public function down(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->dropColumn(['expected_result', 'result_ordered']);
        });
    }
};
