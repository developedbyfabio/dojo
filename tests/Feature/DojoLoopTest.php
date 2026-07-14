<?php

namespace Tests\Feature;

use App\Livewire\ExercisePlay;
use App\Models\Exercise;
use App\Models\Profile;
use App\Services\Curriculum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class DojoLoopTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        File::deleteDirectory(base_path('workspace/teste-modulo'));

        parent::tearDown();
    }

    /**
     * @return array{0: Exercise, 1: Exercise}
     */
    private function seedTwoExercises(): array
    {
        $a = Exercise::create([
            'slug' => 'teste-modulo/01-soma',
            'module_slug' => 'teste-modulo',
            'module_title' => 'Teste',
            'module_order' => 1,
            'exercise_order' => 1,
            'title' => 'Soma',
            'statement_md' => 'Some dois números.',
            'concept_md' => 'Use `+`.',
            'type' => 'php_function',
            'difficulty' => 2,
            'xp' => 20,
            'function_name' => 'somar',
            'starter_code' => "<?php\nfunction somar(int \$a, int \$b): int { return 0; }\n",
            'test_cases' => [
                ['args' => [2, 3], 'expected' => 5],
                ['args' => [10, 1], 'expected' => 11],
            ],
            'hints' => ['Use o operador +.'],
        ]);

        $b = Exercise::create([
            'slug' => 'teste-modulo/02-outro',
            'module_slug' => 'teste-modulo',
            'module_title' => 'Teste',
            'module_order' => 1,
            'exercise_order' => 2,
            'title' => 'Outro',
            'statement_md' => 'Outro.',
            'type' => 'php_function',
            'difficulty' => 1,
            'xp' => 10,
            'function_name' => 'nada',
            'starter_code' => "<?php\nfunction nada(): int { return 0; }\n",
            'test_cases' => [['args' => [], 'expected' => 0]],
            'hints' => [],
        ]);

        return [$a, $b];
    }

    private function writeSolution(Exercise $exercise, string $code): void
    {
        $path = $exercise->absoluteWorkspacePath();
        File::ensureDirectoryExists(dirname($path));
        File::put($path, $code);
    }

    public function test_conclui_ganha_xp_inicia_streak_e_desbloqueia_proximo(): void
    {
        [$a, $b] = $this->seedTwoExercises();

        $this->writeSolution($a, "<?php\nfunction somar(int \$x, int \$y): int { return \$x + \$y; }\n");

        $component = Livewire::test(ExercisePlay::class, ['slug' => $a->slug])->call('run');

        $this->assertTrue($component->get('result')['passed']);
        $this->assertSame(20, $component->get('completion')['awarded_xp']);

        $profile = Profile::current();
        $this->assertSame(20, $profile->total_xp);
        $this->assertSame(1, $profile->streak);

        $this->assertTrue(app(Curriculum::class)->isAvailable($b->fresh()));
    }

    public function test_solucao_errada_nao_passa_nem_da_xp(): void
    {
        [$a] = $this->seedTwoExercises();

        $this->writeSolution($a, "<?php\nfunction somar(int \$x, int \$y): int { return 0; }\n");

        $component = Livewire::test(ExercisePlay::class, ['slug' => $a->slug])->call('run');

        $this->assertFalse($component->get('result')['passed']);
        $this->assertNull($component->get('completion'));
        $this->assertSame(0, Profile::current()->total_xp);
    }

    public function test_erro_de_sintaxe_vira_mensagem_amigavel(): void
    {
        [$a] = $this->seedTwoExercises();

        $this->writeSolution($a, "<?php\nfunction somar(int \$x, int \$y): int { return \$x + \n");

        $component = Livewire::test(ExercisePlay::class, ['slug' => $a->slug])->call('run');

        $this->assertFalse($component->get('result')['passed']);
        $this->assertStringContainsString('sintaxe', $component->get('result')['error']);
    }

    public function test_nao_da_xp_duas_vezes(): void
    {
        [$a] = $this->seedTwoExercises();

        $this->writeSolution($a, "<?php\nfunction somar(int \$x, int \$y): int { return \$x + \$y; }\n");

        Livewire::test(ExercisePlay::class, ['slug' => $a->slug])->call('run')->call('run');

        $this->assertSame(20, Profile::current()->total_xp);
    }

    public function test_bloqueia_exercicio_nao_desbloqueado(): void
    {
        [, $b] = $this->seedTwoExercises();

        Livewire::test(ExercisePlay::class, ['slug' => $b->slug])
            ->assertRedirect(route('dashboard'));
    }

    public function test_run_dispara_evento_de_resultado(): void
    {
        [$a] = $this->seedTwoExercises();

        // sucesso
        $this->writeSolution($a, "<?php\nfunction somar(int \$x, int \$y): int { return \$x + \$y; }\n");
        Livewire::test(ExercisePlay::class, ['slug' => $a->slug])
            ->call('run')
            ->assertDispatched('resultado-exercicio', sucesso: true);

        // erro
        $this->writeSolution($a, "<?php\nfunction somar(int \$x, int \$y): int { return 0; }\n");
        Livewire::test(ExercisePlay::class, ['slug' => $a->slug])
            ->call('run')
            ->assertDispatched('resultado-exercicio', sucesso: false);
    }

    public function test_proximo_exercicio_navega_sem_passar_pelo_painel(): void
    {
        [$a, $b] = $this->seedTwoExercises();

        $this->writeSolution($a, "<?php\nfunction somar(int \$x, int \$y): int { return \$x + \$y; }\n");

        Livewire::test(ExercisePlay::class, ['slug' => $a->slug])
            ->call('run')
            ->call('goToNext')
            ->assertRedirect(route('exercise', $b->slug));
    }

    public function test_ultimo_exercicio_volta_ao_painel(): void
    {
        [, $b] = $this->seedTwoExercises();

        // desbloqueia o segundo concluindo o primeiro, depois abre o segundo (último)
        [$a] = [Exercise::where('slug', 'teste-modulo/01-soma')->first()];
        $this->writeSolution($a, "<?php\nfunction somar(int \$x, int \$y): int { return \$x + \$y; }\n");
        Livewire::test(ExercisePlay::class, ['slug' => $a->slug])->call('run');

        $this->writeSolution($b, "<?php\nfunction nada(): int { return 0; }\n");
        Livewire::test(ExercisePlay::class, ['slug' => $b->slug])
            ->call('run')
            ->call('goToNext')
            ->assertRedirect(route('dashboard'));
    }

    public function test_from_scratch_eh_importado_e_lido(): void
    {
        $importer = app(\App\Services\ExerciseImporter::class);
        $tmp = base_path('storage/framework/testing/content-fs');
        File::ensureDirectoryExists($tmp);
        File::put($tmp.'/pack.yml', <<<'YAML'
        - slug: fs-modulo/01-do-zero
          module_slug: fs-modulo
          module_title: "FS"
          module_order: 1
          exercise_order: 1
          title: "Do zero"
          difficulty: 2
          from_scratch: true
          function_name: dobro
          statement_md: "Crie dobro."
          starter_code: "<?php\n// crie dobro(int $n): int"
          hints: []
          test_cases:
            - { args: [2], expected: 4 }
        YAML);

        $importer->import($tmp);
        File::deleteDirectory($tmp);

        $ex = Exercise::where('slug', 'fs-modulo/01-do-zero')->first();
        $this->assertNotNull($ex);
        $this->assertTrue($ex->from_scratch);
    }
}
