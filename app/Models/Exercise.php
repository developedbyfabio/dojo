<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Exercise extends Model
{
    protected $guarded = [];

    protected $attributes = [
        'variation' => 1,
    ];

    protected $casts = [
        'module_order' => 'integer',
        'exercise_order' => 'integer',
        'variation' => 'integer',
        'difficulty' => 'integer',
        'xp' => 'integer',
        'from_scratch' => 'boolean',
        'test_cases' => 'array',
        'hints' => 'array',
        'tags' => 'array',
        'expected_result' => 'array',
        'result_ordered' => 'boolean',
    ];

    public function progress(): HasOne
    {
        return $this->hasOne(ExerciseProgress::class);
    }

    /**
     * Nome do arquivo que o aluno edita, conforme o tipo do exercício.
     */
    public function workspaceFilename(): string
    {
        return match ($this->type) {
            'sql_query' => 'solucao.sql',
            default => 'solucao.php',
        };
    }

    /**
     * Caminho relativo (dentro do projeto) do arquivo que o aluno edita.
     */
    public function workspacePath(): string
    {
        return "workspace/{$this->slug}/{$this->workspaceFilename()}";
    }

    public function absoluteWorkspacePath(): string
    {
        return base_path($this->workspacePath());
    }

    public function isCompleted(): bool
    {
        return (bool) ($this->progress?->completed);
    }

    /**
     * Slug do grupo (conceito). Cai no próprio slug quando ausente.
     */
    public function groupSlug(): string
    {
        return $this->group_slug ?: $this->slug;
    }
}
