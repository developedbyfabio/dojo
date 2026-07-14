<?php

namespace App\Services;

use App\Models\Profile;
use Illuminate\Support\Collection;

class Badges
{
    public function __construct(private Curriculum $curriculum) {}

    /**
     * Lista de badges com estado (conquistado ou não), derivados do progresso
     * atual — sem tabela própria. Contagens por GRUPO (mesma trilha do painel).
     *
     * @return Collection<int, array{key:string, emoji:string, label:string, description:string, earned:bool}>
     */
    public function all(): Collection
    {
        $profile = Profile::current();

        $all = $this->curriculum->all();
        $primaries = $this->curriculum->primaries($all);

        $total = $primaries->count();
        $done = $primaries->filter(fn ($p) => $this->curriculum->stateOf($p, $all) === 'concluido')->count();

        // Módulos com todos os grupos concluídos.
        $modulosCompletos = $primaries
            ->groupBy('module_slug')
            ->filter(fn ($grupo) => $grupo->every(fn ($p) => $this->curriculum->stateOf($p, $all) === 'concluido'))
            ->count();

        $defs = [
            [
                'key' => 'primeiro-passo',
                'emoji' => '🌱',
                'label' => 'Primeiro passo',
                'description' => 'Conclua seu primeiro exercício.',
                'earned' => $done >= 1,
            ],
            [
                'key' => 'dez',
                'emoji' => '🔟',
                'label' => 'Pegando o ritmo',
                'description' => 'Conclua 10 exercícios.',
                'earned' => $done >= 10,
            ],
            [
                'key' => 'modulo',
                'emoji' => '📦',
                'label' => 'Módulo fechado',
                'description' => 'Conclua um módulo inteiro.',
                'earned' => $modulosCompletos >= 1,
            ],
            [
                'key' => 'metade',
                'emoji' => '🎯',
                'label' => 'Meio caminho',
                'description' => 'Conclua metade dos exercícios.',
                'earned' => $total > 0 && $done >= (int) ceil($total / 2),
            ],
            [
                'key' => 'streak3',
                'emoji' => '🔥',
                'label' => 'Três dias',
                'description' => 'Alcance um streak de 3 dias.',
                'earned' => $profile->longest_streak >= 3,
            ],
            [
                'key' => 'streak7',
                'emoji' => '🗓️',
                'label' => 'Semana cheia',
                'description' => 'Alcance um streak de 7 dias.',
                'earned' => $profile->longest_streak >= 7,
            ],
            [
                'key' => 'nivel5',
                'emoji' => '⭐',
                'label' => 'Nível 5',
                'description' => 'Chegue ao nível 5.',
                'earned' => $profile->level >= 5,
            ],
            [
                'key' => 'faixa-preta',
                'emoji' => '🥋',
                'label' => 'Faixa preta',
                'description' => 'Conclua todos os exercícios.',
                'earned' => $total > 0 && $done === $total,
            ],
        ];

        return collect($defs);
    }
}
