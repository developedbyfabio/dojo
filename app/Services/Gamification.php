<?php

namespace App\Services;

use App\Models\Exercise;
use App\Models\ExerciseProgress;
use App\Models\Profile;
use Illuminate\Support\Carbon;

class Gamification
{
    /**
     * XP acumulado necessário para ALCANÇAR o nível informado.
     * Nível 1 = 0; nível L = base * (L-1) * L / 2.
     */
    public function xpForLevel(int $level): int
    {
        if ($level <= 1) {
            return 0;
        }

        $base = (int) config('dojo.level_base_xp', 100);

        return (int) ($base * ($level - 1) * $level / 2);
    }

    /**
     * Nível correspondente a um total de XP.
     */
    public function levelForXp(int $totalXp): int
    {
        $level = 1;

        while ($this->xpForLevel($level + 1) <= $totalXp) {
            $level++;
        }

        return $level;
    }

    /**
     * XP que este exercício vale.
     */
    public function xpFor(Exercise $exercise): int
    {
        return $exercise->difficulty * (int) config('dojo.xp_per_difficulty', 10);
    }

    /**
     * Dados de progresso do nível atual, para a barra de XP.
     *
     * @return array{level:int, xp_into_level:int, xp_for_next:int, ratio:float}
     */
    public function levelProgress(Profile $profile): array
    {
        $level = $profile->level;
        $floor = $this->xpForLevel($level);
        $ceil = $this->xpForLevel($level + 1);
        $span = max(1, $ceil - $floor);
        $into = $profile->total_xp - $floor;

        return [
            'level' => $level,
            'xp_into_level' => $into,
            'xp_for_next' => $ceil - $profile->total_xp,
            'ratio' => min(1.0, max(0.0, $into / $span)),
        ];
    }

    /**
     * Progresso da meta diária de hoje.
     *
     * @return array{done:int, goal:int, ratio:float, met:bool}
     */
    public function dailyGoal(): array
    {
        $goal = max(1, (int) config('dojo.daily_goal', 3));

        $done = ExerciseProgress::where('completed', true)
            ->whereDate('completed_at', Carbon::today())
            ->count();

        return [
            'done' => $done,
            'goal' => $goal,
            'ratio' => min(1.0, $done / $goal),
            'met' => $done >= $goal,
        ];
    }

    /**
     * Registra a conclusão de um exercício: dá XP, atualiza streak/nível.
     * Idempotente — se já estava concluído, não faz nada.
     *
     * @return array{awarded_xp:int, leveled_up:bool, new_level:int, streak:int}|null
     *         null se já estava concluído.
     */
    public function completeExercise(Exercise $exercise): ?array
    {
        $progress = ExerciseProgress::firstOrCreate(['exercise_id' => $exercise->id]);

        if ($progress->completed) {
            return null;
        }

        $progress->completed = true;
        $progress->completed_at = now();
        $progress->save();

        $profile = Profile::current();
        $previousLevel = $profile->level;

        $awarded = $this->xpFor($exercise);
        $profile->total_xp += $awarded;
        $profile->level = $this->levelForXp($profile->total_xp);

        $this->touchStreak($profile);

        $profile->save();

        return [
            'awarded_xp' => $awarded,
            'leveled_up' => $profile->level > $previousLevel,
            'new_level' => $profile->level,
            'streak' => $profile->streak,
        ];
    }

    /**
     * Atualiza streak com base na última data ativa.
     */
    protected function touchStreak(Profile $profile): void
    {
        $today = Carbon::today();
        $last = $profile->last_active_date;

        if ($last === null) {
            $profile->streak = 1;
        } elseif ($last->isSameDay($today)) {
            // já contou hoje, mantém
        } elseif ($last->copy()->addDay()->isSameDay($today)) {
            $profile->streak++;
        } else {
            $profile->streak = 1;
        }

        $profile->longest_streak = max($profile->longest_streak, $profile->streak);
        $profile->last_active_date = $today;
    }
}
