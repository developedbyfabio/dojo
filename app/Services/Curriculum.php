<?php

namespace App\Services;

use App\Models\Exercise;
use Illuminate\Support\Collection;

class Curriculum
{
    /**
     * Todos os exercícios em ordem, já com o progresso carregado.
     *
     * @return Collection<int, Exercise>
     */
    public function ordered(): Collection
    {
        return Exercise::with('progress')
            ->orderBy('module_order')
            ->orderBy('exercise_order')
            ->get();
    }

    /**
     * Um exercício está disponível se for o primeiro, ou se o anterior
     * (na ordem) estiver concluído.
     *
     * @return bool True se disponível (desbloqueado).
     */
    public function isAvailable(Exercise $exercise, ?Collection $all = null): bool
    {
        // Modo dev: libera tudo.
        if (config('dojo.unlock_all')) {
            return true;
        }

        $all ??= $this->ordered();

        $index = $all->search(fn (Exercise $e) => $e->id === $exercise->id);

        if ($index === false || $index === 0) {
            return true;
        }

        return (bool) $all->get($index - 1)?->isCompleted();
    }

    /**
     * O próximo exercício não concluído que esteja disponível.
     */
    public function nextAvailable(?Collection $all = null): ?Exercise
    {
        $all ??= $this->ordered();

        foreach ($all as $exercise) {
            if (! $exercise->isCompleted() && $this->isAvailable($exercise, $all)) {
                return $exercise;
            }
        }

        return null;
    }

    /**
     * O exercício seguinte na ordem (por module_order, exercise_order),
     * atravessando módulos. null se este for o último de todos.
     */
    public function next(Exercise $exercise, ?Collection $all = null): ?Exercise
    {
        $all ??= $this->ordered();

        $index = $all->search(fn (Exercise $e) => $e->id === $exercise->id);

        if ($index === false) {
            return null;
        }

        return $all->get($index + 1);
    }

    /**
     * Estado de um exercício: 'concluido' | 'disponivel' | 'bloqueado'.
     */
    public function stateOf(Exercise $exercise, ?Collection $all = null): string
    {
        if ($exercise->isCompleted()) {
            return 'concluido';
        }

        return $this->isAvailable($exercise, $all) ? 'disponivel' : 'bloqueado';
    }

    /**
     * Exercícios agrupados por módulo, na ordem.
     *
     * @return Collection<string, Collection<int, Exercise>>
     */
    public function byModule(?Collection $all = null): Collection
    {
        $all ??= $this->ordered();

        return $all->groupBy('module_slug');
    }
}
