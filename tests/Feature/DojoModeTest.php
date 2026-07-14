<?php

namespace Tests\Feature;

use App\Livewire\ExercisePlay;
use App\Models\Exercise;
use App\Models\Profile;
use App\Services\ExerciseImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class DojoModeTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        File::deleteDirectory(base_path('workspace/modo-teste'));
        File::deleteDirectory(base_path('storage/framework/testing/content-mode'));

        parent::tearDown();
    }

    private function makeExercise(): Exercise
    {
        return Exercise::create([
            'slug' => 'modo-teste/01',
            'module_slug' => 'modo-teste',
            'module_title' => 'Modo',
            'module_order' => 1,
            'exercise_order' => 1,
            'title' => 'X',
            'statement_md' => 'Enunciado.',
            'type' => 'php_function',
            'difficulty' => 1,
            'xp' => 10,
            'function_name' => 'f',
            'starter_code' => "<?php\nfunction f() {}\n",
            'test_cases' => [],
            'tags' => ['condicionais', 'if / else'],
            'example' => "<?php\n// exemplo parecido\n",
        ]);
    }

    public function test_toggle_de_modo_persiste_no_profile(): void
    {
        $this->makeExercise();

        $this->assertSame('facil', Profile::current()->mode);

        Livewire::test(ExercisePlay::class, ['slug' => 'modo-teste/01'])
            ->assertSet('mode', 'facil')
            ->call('toggleMode')
            ->assertSet('mode', 'dificil');

        $this->assertSame('dificil', Profile::current()->fresh()->mode);
    }

    public function test_facil_mostra_tags_e_exemplo_dificil_esconde(): void
    {
        $this->makeExercise();

        $component = Livewire::test(ExercisePlay::class, ['slug' => 'modo-teste/01']);

        // Fácil (padrão): tags + rótulo do exemplo aparecem.
        $component->assertSee('condicionais')
            ->assertSee('não é a resposta');

        // Difícil: some tudo.
        $component->call('toggleMode')
            ->assertDontSee('não é a resposta');
    }

    public function test_merge_por_slug_seta_tags_example_sem_criar_nem_alterar_resto(): void
    {
        $exercise = $this->makeExercise();
        // limpa tags/example para provar que o merge os define
        $exercise->update(['tags' => null, 'example' => null]);

        $dir = base_path('storage/framework/testing/content-mode');
        File::ensureDirectoryExists($dir);
        File::put($dir.'/enr.yml', <<<'YAML'
        - slug: modo-teste/01
          tags: ["tagA", "tagB"]
          example: |
            <?php
            // novo exemplo
          statement_md: "**A ideia:** enunciado novo"
        - slug: nao-existe/99
          tags: ["x"]
          example: "<?php"
        YAML);

        $result = app(ExerciseImporter::class)->import($dir);

        $this->assertSame(0, $result['created']);
        $this->assertSame(1, $result['merged']);
        $this->assertSame(1, $result['skipped']); // slug inexistente é ignorado

        $fresh = $exercise->fresh();
        $this->assertSame(['tagA', 'tagB'], $fresh->tags);
        $this->assertStringContainsString('novo exemplo', $fresh->example);
        // statement_md também é mesclável (patch de enunciados)
        $this->assertSame('**A ideia:** enunciado novo', $fresh->statement_md);
        // demais campos intactos
        $this->assertSame('X', $fresh->title);
        $this->assertSame(10, $fresh->xp);

        // não criou o exercício inexistente
        $this->assertNull(Exercise::where('slug', 'nao-existe/99')->first());
    }
}
