<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exercises', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('module_slug');
            $table->string('module_title');
            $table->unsignedInteger('module_order');
            $table->unsignedInteger('exercise_order');
            $table->string('title');
            $table->text('statement_md');
            $table->text('concept_md')->nullable();
            $table->string('type')->default('php_function');
            $table->unsignedTinyInteger('difficulty')->default(1);
            $table->unsignedInteger('xp')->default(0);
            $table->string('function_name')->nullable();
            $table->text('starter_code')->nullable();
            $table->json('test_cases')->nullable();
            $table->json('hints')->nullable();
            $table->timestamps();

            $table->index(['module_order', 'exercise_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exercises');
    }
};
