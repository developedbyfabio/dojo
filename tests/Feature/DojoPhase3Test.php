<?php

namespace Tests\Feature;

use App\Models\Exercise;
use App\Services\CodeRunner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DojoPhase3Test extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        File::deleteDirectory(base_path('workspace/07-laravel/zz-teste'));
        File::delete(base_path('sandbox/app/Solucao.php'));
        File::delete(base_path('sandbox/tests/Feature/SolucaoTest.php'));

        parent::tearDown();
    }

    private function makeArtisanExercise(): Exercise
    {
        return Exercise::create([
            'slug' => '07-laravel/zz-teste',
            'module_slug' => '07-laravel',
            'module_title' => 'Laravel',
            'module_order' => 7,
            'exercise_order' => 99,
            'title' => 'Teste',
            'statement_md' => '.',
            'type' => 'artisan_command',
            'difficulty' => 2,
            'xp' => 20,
            'test_code' => <<<'PHP'
            <?php
            namespace Sandbox\Tests\Feature;
            use Sandbox\Tests\TestCase;
            class SolucaoTest extends TestCase
            {
                public function test_ola(): void
                {
                    $this->artisan('dojo:zz')->expectsOutput('zz ok')->assertExitCode(0);
                }
            }
            PHP,
        ]);
    }

    private function writeSolution(Exercise $exercise, string $code): void
    {
        $path = $exercise->absoluteWorkspacePath();
        File::ensureDirectoryExists(dirname($path));
        File::put($path, $code);
    }

    public function test_artisan_command_ponta_a_ponta_no_sandbox(): void
    {
        if (! File::exists(base_path('sandbox/phpunit.xml'))) {
            $this->markTestSkipped('sandbox não montado.');
        }

        $exercise = $this->makeArtisanExercise();

        $this->writeSolution($exercise, <<<'PHP'
        <?php
        namespace Sandbox;
        use Illuminate\Console\Command;
        class Solucao extends Command
        {
            protected $signature = 'dojo:zz';
            public function handle(): int
            {
                $this->line('zz ok');
                return self::SUCCESS;
            }
        }
        PHP);

        $result = app(CodeRunner::class)->run($exercise);

        $this->assertTrue($result['passed'], 'esperava passar; got: '.json_encode($result['cases']));
        $this->assertCount(1, $result['cases']);
    }

    public function test_solucao_errada_falha_com_caso_vermelho(): void
    {
        if (! File::exists(base_path('sandbox/phpunit.xml'))) {
            $this->markTestSkipped('sandbox não montado.');
        }

        $exercise = $this->makeArtisanExercise();

        $this->writeSolution($exercise, <<<'PHP'
        <?php
        namespace Sandbox;
        use Illuminate\Console\Command;
        class Solucao extends Command
        {
            protected $signature = 'dojo:zz';
            public function handle(): int
            {
                $this->line('errado');
                return self::SUCCESS;
            }
        }
        PHP);

        $result = app(CodeRunner::class)->run($exercise);

        $this->assertFalse($result['passed']);
        $this->assertFalse($result['cases'][0]['ok']);
    }
}
