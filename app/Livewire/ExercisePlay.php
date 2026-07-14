<?php

namespace App\Livewire;

use App\Livewire\Concerns\ManagesStudyMode;
use App\Models\AttemptLog;
use App\Models\Exercise;
use App\Models\ExerciseProgress;
use App\Services\CodeRunner;
use App\Services\Curriculum;
use App\Services\Gamification;
use App\Services\Workspace;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class ExercisePlay extends Component
{
    use ManagesStudyMode;

    public string $slug;

    /** Resultado da última execução. */
    public array $result = [];

    /** Quantas dicas já foram reveladas. */
    public int $revealedHints = 0;

    /** Feedback de conclusão (XP ganho, level-up, streak) — só logo após passar. */
    public ?array $completion = null;

    public function mount(string $slug, Curriculum $curriculum, Workspace $workspace): void
    {
        $this->slug = $slug;

        $exercise = Exercise::with('progress')->where('slug', $slug)->first();

        if (! $exercise) {
            abort(404);
        }

        // Bloqueio linear: não deixa abrir exercício que ainda não desbloqueou.
        if (! $curriculum->isAvailable($exercise)) {
            session()->flash('locked', 'Esse exercício ainda está bloqueado. Conclua o anterior primeiro.');
            $this->redirectRoute('dashboard', navigate: true);

            return;
        }

        // Garante que o solucao.php exista para o VS Code abrir.
        $workspace->ensure($exercise);

        $this->revealedHints = (int) ($exercise->progress?->hints_used ?? 0);
    }

    #[Computed]
    public function exercise(): Exercise
    {
        return Exercise::with('progress')->where('slug', $this->slug)->firstOrFail();
    }

    public function run(CodeRunner $runner, Gamification $gamification): void
    {
        $exercise = $this->exercise();
        $this->completion = null;

        // Conta a tentativa.
        $progress = ExerciseProgress::firstOrCreate(['exercise_id' => $exercise->id]);
        $progress->increment('attempts');

        $this->result = $runner->run($exercise);

        $passou = $this->result['passed'] ?? false;

        // Histórico de tentativas.
        AttemptLog::create(['exercise_id' => $exercise->id, 'passed' => $passou]);

        if ($passou) {
            // Idempotente: só dá XP na primeira vez.
            $this->completion = $gamification->completeExercise($exercise);
            unset($this->exercise); // limpa cache do computed p/ refletir conclusão
        }

        // Avisa o front para os efeitos visuais (confete / shake).
        $this->dispatch('resultado-exercicio', sucesso: $passou);

        // Level-up ganha um efeito próprio, mais forte.
        if ($this->completion && $this->completion['leveled_up']) {
            $this->dispatch('subiu-nivel', nivel: $this->completion['new_level']);
        }
    }

    /**
     * Vai para o próximo exercício na ordem, sem passar pelo painel.
     */
    public function goToNext(Curriculum $curriculum): void
    {
        $next = $curriculum->next($this->exercise());

        if ($next) {
            $this->redirectRoute('exercise', ['slug' => $next->slug], navigate: true);
        } else {
            $this->redirectRoute('dashboard', navigate: true);
        }
    }

    public function revealHint(): void
    {
        $exercise = $this->exercise();
        $total = count($exercise->hints ?? []);

        if ($this->revealedHints < $total) {
            $this->revealedHints++;

            $progress = ExerciseProgress::firstOrCreate(['exercise_id' => $exercise->id]);
            $progress->hints_used = max($progress->hints_used, $this->revealedHints);
            $progress->save();
        }
    }

    public function resetExercise(Workspace $workspace): void
    {
        $workspace->reset($this->exercise());
        $this->result = [];
        $this->completion = null;
    }

    public function render(Gamification $gamification, Curriculum $curriculum)
    {
        $exercise = $this->exercise();
        $next = $curriculum->next($exercise);

        $attempts = AttemptLog::where('exercise_id', $exercise->id)->latest()->get();
        $variations = $curriculum->variationsOf($exercise->groupSlug());

        return view('livewire.exercise-play', [
            'exercise' => $exercise,
            'variations' => $variations,
            'statementHtml' => Str::markdown($exercise->statement_md ?? ''),
            'conceptHtml' => $exercise->concept_md ? Str::markdown($exercise->concept_md) : null,
            'completed' => $exercise->isCompleted(),
            'xpValue' => $gamification->xpFor($exercise),
            'next' => $next,
            'isLast' => $next === null,
            'attempts' => $attempts,
            'attemptsTotal' => $attempts->count(),
            'attemptsPassed' => $attempts->where('passed', true)->count(),
        ]);
    }
}
