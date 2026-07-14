<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Models\AttemptLog;
use App\Models\Exercise;
use App\Models\ExerciseProgress;
use App\Models\Profile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class DojoResetTest extends TestCase
{
    use RefreshDatabase;

    private array $backupsAntes = [];

    protected function setUp(): void
    {
        parent::setUp();

        $base = storage_path('app/dojo-backups');
        $this->backupsAntes = File::isDirectory($base) ? File::directories($base) : [];
    }

    protected function tearDown(): void
    {
        // remove só o backup criado por este teste (nunca backups reais)
        $base = storage_path('app/dojo-backups');
        if (File::isDirectory($base)) {
            foreach (array_diff(File::directories($base), $this->backupsAntes) as $novo) {
                File::deleteDirectory($novo);
            }
        }
        File::deleteDirectory(base_path('workspace/reset-teste'));

        parent::tearDown();
    }

    private function makeExercise(int $ordem, string $starter): Exercise
    {
        return Exercise::create([
            'slug' => "reset-teste/0{$ordem}",
            'module_slug' => 'reset-teste',
            'module_title' => 'Reset',
            'module_order' => 1,
            'exercise_order' => $ordem,
            'title' => "Ex {$ordem}",
            'statement_md' => 'enunciado',
            'type' => 'php_function',
            'difficulty' => 1,
            'xp' => 10,
            'function_name' => 'f',
            'starter_code' => $starter,
            'test_cases' => [],
            'tags' => ['x'],
            'example' => 'ex',
        ]);
    }

    public function test_reset_zera_progresso_restaura_workspace_e_preserva_exercicios(): void
    {
        $stub1 = "<?php\nfunction f() { /* stub */ }\n";
        $e1 = $this->makeExercise(1, $stub1);
        $e2 = $this->makeExercise(2, "<?php\nfunction g() {}\n");

        // progresso a ser apagado
        ExerciseProgress::create(['exercise_id' => $e1->id, 'completed' => true, 'completed_at' => now()]);
        AttemptLog::create(['exercise_id' => $e1->id, 'passed' => true]);
        Profile::current()->update([
            'total_xp' => 120, 'level' => 3, 'streak' => 5, 'longest_streak' => 9,
            'last_active_date' => now()->toDateString(),
        ]);

        // aluno "mexeu" no arquivo
        $path = $e1->absoluteWorkspacePath();
        File::ensureDirectoryExists(dirname($path));
        File::put($path, "<?php\nfunction f() { return 'resposta do aluno'; }\n");

        Livewire::test(Dashboard::class)
            ->call('resetTudo')
            ->assertRedirect(route('dashboard'));

        // progresso zerado
        $this->assertSame(0, ExerciseProgress::count());
        $this->assertSame(0, AttemptLog::count());

        $p = Profile::current()->fresh();
        $this->assertSame(0, $p->total_xp);
        $this->assertSame(1, $p->level);
        $this->assertSame(0, $p->streak);
        $this->assertSame(0, $p->longest_streak);
        $this->assertNull($p->last_active_date);

        // exercícios PRESERVADOS (conteúdo intacto)
        $this->assertSame(2, Exercise::count());
        $this->assertSame(['x'], $e1->fresh()->tags);

        // workspace restaurado ao stub
        $this->assertSame(rtrim($stub1)."\n", File::get($path));

        // backup criado com progresso.json
        $base = storage_path('app/dojo-backups');
        $novos = array_diff(File::directories($base), $this->backupsAntes);
        $this->assertCount(1, $novos);
        $this->assertFileExists(reset($novos).'/progresso.json');
    }

    public function test_cancelar_nao_faz_nada(): void
    {
        $e1 = $this->makeExercise(1, "<?php\n");
        Profile::current()->update(['total_xp' => 50]);

        // Apenas renderizar o dashboard (abrir/cancelar o modal não chama nada no servidor).
        Livewire::test(Dashboard::class)->assertOk();

        $this->assertSame(50, Profile::current()->fresh()->total_xp);
        $this->assertSame(1, Exercise::count());
    }
}
