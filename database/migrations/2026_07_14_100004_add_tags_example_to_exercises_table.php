<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            // Modo Fácil: conceitos (chips) e um exemplo de código parecido.
            $table->json('tags')->nullable()->after('hints');
            $table->text('example')->nullable()->after('tags');
        });
    }

    public function down(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->dropColumn(['tags', 'example']);
        });
    }
};
