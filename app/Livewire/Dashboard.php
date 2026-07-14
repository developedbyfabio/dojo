<?php

namespace App\Livewire;

use App\Livewire\Concerns\ManagesStudyMode;
use App\Models\Profile;
use App\Services\Badges;
use App\Services\Curriculum;
use App\Services\Gamification;
use App\Services\ResetProgress;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Dojo — seu progresso')]
class Dashboard extends Component
{
    use ManagesStudyMode;

    /**
     * Recomeçar do zero: backup + zera progresso + restaura workspace.
     * Disparado pelo botão do Dashboard, após confirmação no modal.
     */
    public function resetTudo(ResetProgress $reset): void
    {
        $reset->run();

        session()->flash('reset_ok', 'Tudo recomeçado! Sua jornada foi zerada — bons treinos. 🥋');
        $this->redirectRoute('dashboard', navigate: true);
    }

    public function render(Curriculum $curriculum, Gamification $gamification, Badges $badges)
    {
        $profile = Profile::current();
        $all = $curriculum->ordered();
        $next = $curriculum->nextAvailable($all);
        $primaries = $curriculum->primaries($all);

        $modules = $curriculum->byModule($all)->map(function ($exercises) use ($curriculum, $all) {
            return [
                'title' => $exercises->first()->module_title,
                'slug' => $exercises->first()->module_slug,
                'exercises' => $exercises->map(fn ($e) => [
                    'exercise' => $e,
                    'state' => $curriculum->stateOf($e, $all),
                ]),
            ];
        })->values();

        return view('livewire.dashboard', [
            'profile' => $profile,
            'levelProgress' => $gamification->levelProgress($profile),
            'modules' => $modules,
            'next' => $next,
            'completedCount' => $primaries->filter(fn ($p) => $curriculum->stateOf($p, $all) === 'concluido')->count(),
            'totalCount' => $primaries->count(),
            'dailyGoal' => $gamification->dailyGoal(),
            'badges' => $badges->all(),
        ]);
    }
}
