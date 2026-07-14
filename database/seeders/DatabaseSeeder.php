<?php

namespace Database\Seeders;

use App\Models\Profile;
use App\Services\ExerciseImporter;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $result = app(ExerciseImporter::class)->import();

        $this->command?->info("Exercícios importados: {$result['created']} criados, {$result['updated']} atualizados, {$result['merged']} enriquecidos, {$result['skipped']} ignorados.");

        // Garante que o perfil único exista.
        Profile::current();
    }
}
