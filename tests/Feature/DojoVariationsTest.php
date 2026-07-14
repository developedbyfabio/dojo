<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Livewire\ExercisePlay;
use App\Models\Exercise;
use App\Models\Profile;
use App\Services\Curriculum;
use App\Services\Gamification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class DojoVariationsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        File::deleteDirectory(base_path('workspace/var-teste'));

        parent::tearDown();
    }

    private function make(array $attrs): Exercise
    {
        return Exercise::create(array_merge([
            'module_slug' => 'var-teste',
            'module_title' => 'Variações',
            'module_order' => 1,
            'type' => 'php_function',
            'difficulty' => 1,
            'xp' => 10,
            'function_name' => 'f',
            'statement_md' => '.',
            'starter_code' => "<?php\nfunction f() {}\n",
            'test_cases' => [],
        ], $attrs));
    }

    public function test_grupo_variacoes_painel_completude_e_desbloqueio(): void
    {
        $a1 = $this->make([
            'slug' => 'var-teste/a', 'group_slug' => 'var-teste/a', 'variation' => 1,
            'exercise_order' => 1, 'title' => 'Grupo A primaria',
        ]);
        $a2 = $this->make([
            'slug' => 'var-teste/a-v2', 'group_slug' => 'var-teste/a', 'variation' => 2,
            'exercise_order' => 1, 'title' => 'Segundo problema do grupo A',
            'difficulty' => 2, 'xp' => 20, // xpFor = difficulty * 10 = 20
        ]);
        $b1 = $this->make([
            'slug' => 'var-teste/b', 'group_slug' => 'var-teste/b', 'variation' => 1,
            'exercise_order' => 2, 'title' => 'Grupo B primaria',
        ]);

        $c = app(Curriculum::class);

        // Painel: uma carta por grupo (só variação 1)
        $this->assertSame(2, $c->primaries()->count());
        $this->assertCount(2, $c->variationsOf('var-teste/a'));

        // Dashboard lista as primárias, não as variações soltas
        Livewire::test(Dashboard::class)
            ->assertSee('Grupo A primaria')
            ->assertSee('Grupo B primaria')
            ->assertDontSee('Segundo problema do grupo A');

        // Grupo B começa bloqueado
        $this->assertFalse($c->isAvailable($b1->fresh()));

        // Concluir a VARIAÇÃO 2 do grupo A
        $feedback = app(Gamification::class)->completeExercise($a2->fresh());
        $this->assertSame(20, $feedback['awarded_xp']);

        // Grupo A concluído (qualquer variação conta) e B desbloqueia
        $this->assertTrue($c->groupCompleted('var-teste/a'));
        $this->assertSame('concluido', $c->stateOf($a1->fresh()));
        $this->assertTrue($c->isAvailable($b1->fresh()));

        // XP da variação creditado; primária do grupo A não marcada isoladamente
        $this->assertSame(20, Profile::current()->total_xp);
        $this->assertFalse((bool) $a1->fresh()->isCompleted());
    }

    public function test_seletor_aparece_so_com_mais_de_uma_variacao(): void
    {
        // grupo com 2 variações -> mostra o seletor "Variações"
        $g1 = $this->make(['slug' => 'var-teste/g', 'group_slug' => 'var-teste/g', 'variation' => 1, 'exercise_order' => 1, 'title' => 'G1']);
        $this->make(['slug' => 'var-teste/g-v2', 'group_slug' => 'var-teste/g', 'variation' => 2, 'exercise_order' => 1, 'title' => 'G2']);

        Livewire::test(ExercisePlay::class, ['slug' => $g1->slug])
            ->assertSee('Variações')
            ->assertSee('Variação 2');
    }

    public function test_seletor_ausente_em_grupo_de_uma_variacao(): void
    {
        $solo = $this->make(['slug' => 'var-teste/solo', 'group_slug' => 'var-teste/solo', 'variation' => 1, 'exercise_order' => 1, 'title' => 'Sozinho']);

        Livewire::test(ExercisePlay::class, ['slug' => $solo->slug])
            ->assertDontSee('Variações');
    }
}
