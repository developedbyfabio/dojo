<?php

namespace App\Services;

use App\Models\Exercise;
use Illuminate\Support\Collection;

class Curriculum
{
    /**
     * Todos os exercícios (todas as variações) em ordem, com progresso.
     *
     * @return Collection<int, Exercise>
     */
    public function all(): Collection
    {
        return Exercise::with('progress')
            ->orderBy('module_order')
            ->orderBy('exercise_order')
            ->orderBy('variation')
            ->get();
    }

    /** Alias histórico. */
    public function ordered(): Collection
    {
        return $this->all();
    }

    /**
     * A trilha do painel: um exercício por grupo (a variação 1), na ordem.
     *
     * @return Collection<int, Exercise>
     */
    public function primaries(?Collection $all = null): Collection
    {
        $all ??= $this->all();

        return $all->filter(fn (Exercise $e) => ($e->variation ?? 1) === 1)->values();
    }

    /**
     * Todas as variações de um grupo, ordenadas por variation.
     *
     * @return Collection<int, Exercise>
     */
    public function variationsOf(string $groupSlug, ?Collection $all = null): Collection
    {
        $all ??= $this->all();

        return $all->filter(fn (Exercise $e) => $e->groupSlug() === $groupSlug)
            ->sortBy(fn (Exercise $e) => $e->variation ?? 1)
            ->values();
    }

    /**
     * Um grupo está concluído se QUALQUER variação dele estiver concluída.
     */
    public function groupCompleted(string $groupSlug, ?Collection $all = null): bool
    {
        $all ??= $this->all();

        return $all->contains(fn (Exercise $e) => $e->groupSlug() === $groupSlug && $e->isCompleted());
    }

    /**
     * Disponibilidade do GRUPO (pela trilha de variações 1): o primeiro está
     * sempre disponível; os demais quando o grupo anterior está concluído.
     */
    public function isGroupAvailable(Exercise $primary, ?Collection $primaries = null, ?Collection $all = null): bool
    {
        if (config('dojo.unlock_all')) {
            return true;
        }

        $primaries ??= $this->primaries($all);
        $all ??= $this->all();

        $index = $primaries->search(fn (Exercise $e) => $e->groupSlug() === $primary->groupSlug());

        if ($index === false || $index === 0) {
            return true;
        }

        return $this->groupCompleted($primaries->get($index - 1)->groupSlug(), $all);
    }

    /**
     * Disponibilidade de um exercício qualquer (inclusive variação): resolve
     * pelo grupo. Se o grupo está liberado, todas as variações abrem.
     */
    public function isAvailable(Exercise $exercise, ?Collection $all = null): bool
    {
        if (config('dojo.unlock_all')) {
            return true;
        }

        $all ??= $this->all();
        $primaries = $this->primaries($all);
        $primary = $primaries->first(fn (Exercise $e) => $e->groupSlug() === $exercise->groupSlug()) ?? $exercise;

        return $this->isGroupAvailable($primary, $primaries, $all);
    }

    /**
     * Próximo grupo não concluído e disponível (para o "Continuar" do painel).
     */
    public function nextAvailable(?Collection $all = null): ?Exercise
    {
        $all ??= $this->all();
        $primaries = $this->primaries($all);

        foreach ($primaries as $primary) {
            if (! $this->groupCompleted($primary->groupSlug(), $all)
                && $this->isGroupAvailable($primary, $primaries, $all)) {
                return $primary;
            }
        }

        return null;
    }

    /**
     * O próximo GRUPO na ordem (variação 1). "Próximo" nunca troca de variação.
     */
    public function next(Exercise $exercise, ?Collection $all = null): ?Exercise
    {
        $all ??= $this->all();
        $primaries = $this->primaries($all);

        $index = $primaries->search(fn (Exercise $e) => $e->groupSlug() === $exercise->groupSlug());

        if ($index === false) {
            return null;
        }

        return $primaries->get($index + 1);
    }

    /**
     * Estado de um grupo (a partir da sua variação 1): 'concluido' | 'disponivel' | 'bloqueado'.
     */
    public function stateOf(Exercise $primary, ?Collection $all = null): string
    {
        $all ??= $this->all();

        if ($this->groupCompleted($primary->groupSlug(), $all)) {
            return 'concluido';
        }

        return $this->isGroupAvailable($primary, $this->primaries($all), $all) ? 'disponivel' : 'bloqueado';
    }

    /**
     * Grupos (variações 1) agrupados por módulo, na ordem — para o painel.
     *
     * @return Collection<string, Collection<int, Exercise>>
     */
    public function byModule(?Collection $all = null): Collection
    {
        $all ??= $this->all();

        return $this->primaries($all)->groupBy('module_slug');
    }
}
