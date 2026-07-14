<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            // Grupo (conceito) e posição da variação dentro do grupo.
            $table->string('group_slug')->nullable()->after('slug');
            $table->unsignedInteger('variation')->default(1)->after('group_slug');
            $table->index(['group_slug', 'variation']);
        });

        // Backfill: cada exercício existente é a variação 1 do seu próprio grupo.
        DB::table('exercises')->whereNull('group_slug')->update([
            'group_slug' => DB::raw('slug'),
        ]);
    }

    public function down(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->dropIndex(['group_slug', 'variation']);
            $table->dropColumn(['group_slug', 'variation']);
        });
    }
};
