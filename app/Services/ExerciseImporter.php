<?php

namespace App\Services;

use App\Models\Exercise;
use Illuminate\Support\Facades\File;
use Symfony\Component\Yaml\Yaml;

class ExerciseImporter
{
    /**
     * Diretório padrão com os arquivos .yml de conteúdo.
     */
    public function contentPath(): string
    {
        return database_path('seeders/content');
    }

    /**
     * Importa todos os exercícios dos arquivos .yml. Idempotente, sem tocar no
     * progresso do aluno. Faz dois passes:
     *   1) entradas completas → upsert (cria/atualiza) por slug;
     *   2) entradas parciais (só slug + campos como tags/example) → merge por
     *      slug, sem criar exercício novo nem mexer nos demais campos.
     * O segundo passe roda depois do primeiro para não depender da ordem dos arquivos.
     *
     * @return array{created:int, updated:int, merged:int, skipped:int}
     */
    public function import(?string $path = null): array
    {
        $path ??= $this->contentPath();

        $full = [];
        $partial = [];

        foreach (File::glob($path.'/*.yml') as $file) {
            foreach (Yaml::parseFile($file) ?? [] as $data) {
                if ($this->isFullExercise($data)) {
                    $full[] = $data;
                } else {
                    $partial[] = $data;
                }
            }
        }

        $created = 0;
        $updated = 0;
        $merged = 0;
        $skipped = 0;

        foreach ($full as $data) {
            $this->upsert($data) === 'created' ? $created++ : $updated++;
        }

        foreach ($partial as $data) {
            $this->merge($data) ? $merged++ : $skipped++;
        }

        return compact('created', 'updated', 'merged', 'skipped');
    }

    /**
     * Uma entrada é "completa" quando traz os campos estruturais do exercício.
     * Caso contrário é um enriquecimento (merge por slug).
     *
     * @param  array<string, mixed>  $data
     */
    protected function isFullExercise(array $data): bool
    {
        return isset($data['module_slug'], $data['module_order'], $data['title']);
    }

    /**
     * Mescla campos de enriquecimento num exercício existente (por slug).
     * Só toca nos campos presentes na entrada (menos o slug). Ignora se o
     * exercício ainda não existe.
     *
     * @param  array<string, mixed>  $data
     * @return bool True se mesclou; false se pulou (slug inexistente).
     */
    protected function merge(array $data): bool
    {
        $exercise = Exercise::where('slug', $data['slug'] ?? null)->first();

        if (! $exercise) {
            return false;
        }

        $fields = collect($data)
            ->except('slug')
            ->only(['tags', 'example', 'concept_md', 'hints', 'statement_md'])
            ->all();

        if ($fields !== []) {
            $exercise->update($fields);
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return 'created'|'updated'
     */
    protected function upsert(array $data): string
    {
        $exists = Exercise::where('slug', $data['slug'])->exists();

        Exercise::updateOrCreate(
            ['slug' => $data['slug']],
            [
                'group_slug' => $data['group_slug'] ?? $data['slug'],
                'variation' => $data['variation'] ?? 1,
                'module_slug' => $data['module_slug'],
                'module_title' => $data['module_title'],
                'module_order' => $data['module_order'],
                'exercise_order' => $data['exercise_order'],
                'title' => $data['title'],
                'statement_md' => $data['statement_md'] ?? '',
                'concept_md' => $data['concept_md'] ?? null,
                'type' => $data['type'] ?? 'php_function',
                'from_scratch' => $data['from_scratch'] ?? false,
                'difficulty' => $data['difficulty'] ?? 1,
                'xp' => $data['xp'] ?? (($data['difficulty'] ?? 1) * (int) config('dojo.xp_per_difficulty', 10)),
                'function_name' => $data['function_name'] ?? null,
                'starter_code' => $data['starter_code'] ?? null,
                'test_cases' => $data['test_cases'] ?? [],
                'hints' => $data['hints'] ?? [],
                'tags' => $data['tags'] ?? null,
                'example' => $data['example'] ?? null,
                'expected_result' => $data['expected_result'] ?? null,
                'result_ordered' => $data['result_ordered'] ?? true,
                'test_code' => $data['test_code'] ?? null,
            ]
        );

        return $exists ? 'updated' : 'created';
    }
}
