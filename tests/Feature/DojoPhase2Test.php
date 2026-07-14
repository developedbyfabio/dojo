<?php

namespace Tests\Feature;

use App\Livewire\ExercisePlay;
use App\Models\Exercise;
use App\Models\ExerciseProgress;
use App\Services\Badges;
use App\Services\ExerciseImporter;
use App\Services\Gamification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class DojoPhase2Test extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        File::deleteDirectory(base_path('workspace/06-sql/99-teste'));
        File::deleteDirectory(base_path('storage/framework/testing/content-p2'));

        parent::tearDown();
    }

    private function makeExercise(array $overrides = []): Exercise
    {
        return Exercise::create(array_merge([
            'slug' => 'm/'.uniqid(),
            'module_slug' => 'm',
            'module_title' => 'M',
            'module_order' => 1,
            'exercise_order' => 1,
            'title' => 'X',
            'statement_md' => '.',
            'type' => 'php_function',
            'difficulty' => 1,
            'xp' => 10,
        ], $overrides));
    }

    public function test_meta_diaria_conta_concluidos_de_hoje(): void
    {
        config()->set('dojo.daily_goal', 2);
        $e = $this->makeExercise();
        ExerciseProgress::create([
            'exercise_id' => $e->id,
            'completed' => true,
            'completed_at' => now(),
        ]);

        $meta = app(Gamification::class)->dailyGoal();

        $this->assertSame(1, $meta['done']);
        $this->assertSame(2, $meta['goal']);
        $this->assertFalse($meta['met']);
    }

    public function test_badge_primeiro_passo_desbloqueia_com_um_concluido(): void
    {
        $e = $this->makeExercise();

        $antes = app(Badges::class)->all()->firstWhere('key', 'primeiro-passo');
        $this->assertFalse($antes['earned']);

        ExerciseProgress::create(['exercise_id' => $e->id, 'completed' => true, 'completed_at' => now()]);

        $depois = app(Badges::class)->all()->firstWhere('key', 'primeiro-passo');
        $this->assertTrue($depois['earned']);
    }

    public function test_workspace_filename_por_tipo(): void
    {
        $php = $this->makeExercise(['type' => 'php_function']);
        $sql = $this->makeExercise(['type' => 'sql_query']);

        $this->assertSame('solucao.php', $php->workspaceFilename());
        $this->assertSame('solucao.sql', $sql->workspaceFilename());
        $this->assertStringEndsWith('/solucao.sql', $sql->workspacePath());
    }

    public function test_importer_le_campos_sql(): void
    {
        $dir = base_path('storage/framework/testing/content-p2');
        File::ensureDirectoryExists($dir);
        File::put($dir.'/sql.yml', <<<'YAML'
        - slug: m-sql/01
          module_slug: m-sql
          module_title: "SQL"
          module_order: 9
          exercise_order: 1
          title: "Q"
          type: sql_query
          difficulty: 2
          result_ordered: false
          statement_md: "."
          expected_result:
            - { nome: "Ana" }
        YAML);

        app(ExerciseImporter::class)->import($dir);

        $ex = Exercise::where('slug', 'm-sql/01')->first();
        $this->assertNotNull($ex);
        $this->assertSame('sql_query', $ex->type);
        $this->assertFalse($ex->result_ordered);
        $this->assertSame([['nome' => 'Ana']], $ex->expected_result);
    }

    public function test_sql_query_ponta_a_ponta(): void
    {
        try {
            DB::connection('dojo_sql')->getPdo();
            $temAna = DB::connection('dojo_sql')->table('clientes')->where('id', 1)->value('nome');
        } catch (\Throwable $e) {
            $this->markTestSkipped('banco dojo_sql indisponível (rode dojo:sql-init): '.$e->getMessage());
        }

        if ($temAna !== 'Ana') {
            $this->markTestSkipped('dojo_sql não semeado (rode php artisan dojo:sql-init).');
        }

        $ex = $this->makeExercise([
            'slug' => '06-sql/99-teste',
            'module_slug' => '06-sql',
            'type' => 'sql_query',
            'result_ordered' => true,
            'expected_result' => [['nome' => 'Ana']],
        ]);

        $path = $ex->absoluteWorkspacePath();
        File::ensureDirectoryExists(dirname($path));
        File::put($path, "SELECT nome FROM clientes WHERE id = 1;\n");

        $component = Livewire::test(ExercisePlay::class, ['slug' => $ex->slug])->call('run');

        $this->assertTrue($component->get('result')['passed']);
    }
}
