<?php

namespace App\Services;

use App\Models\Exercise;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

class CodeRunner
{
    /**
     * Executa a solução do aluno para um exercício, num subprocesso isolado
     * com timeout. Nunca lança — sempre devolve um resultado.
     *
     * @return array{
     *   ok: bool,
     *   error: ?string,
     *   cases: array<int, array{n:int,input:string,expected:string,got:string,ok:bool}>,
     *   sql: ?array{columns:array,expected_rows:array,got_rows:array,match:bool,message:?string},
     *   passed: bool
     * }
     */
    public function run(Exercise $exercise): array
    {
        return match ($exercise->type) {
            'php_function' => $this->runPhpFunction($exercise),
            'sql_query' => $this->runSqlQuery($exercise),
            'artisan_command', 'http_endpoint', 'livewire_component' => $this->runLaravelTest($exercise),
            default => $this->error("Tipo de exercício '{$exercise->type}' ainda não é suportado."),
        };
    }

    protected function runPhpFunction(Exercise $exercise): array
    {
        $solutionPath = $exercise->absoluteWorkspacePath();

        if (! File::exists($solutionPath)) {
            return $this->error('Arquivo da solução não encontrado. Rode `php artisan dojo:workspace-init`.');
        }

        $decoded = $this->runHarness('harness/run_php_function.php', $solutionPath, [
            'function_name' => $exercise->function_name,
            'test_cases' => $exercise->test_cases ?? [],
        ]);

        if ($decoded === null || ! array_key_exists('ok', $decoded)) {
            return $this->error(
                'Seu código demorou demais (possível loop infinito) ou travou. Revise e rode de novo.'
            );
        }

        $cases = $decoded['cases'] ?? [];
        $passed = ($decoded['ok'] ?? false)
            && count($cases) > 0
            && collect($cases)->every(fn ($c) => $c['ok'] ?? false);

        return [
            'ok' => (bool) ($decoded['ok'] ?? false),
            'error' => $decoded['error'] ?? null,
            'cases' => $cases,
            'sql' => null,
            'passed' => $passed,
        ];
    }

    protected function runSqlQuery(Exercise $exercise): array
    {
        $solutionPath = $exercise->absoluteWorkspacePath();

        if (! File::exists($solutionPath)) {
            return $this->error('Arquivo da solução não encontrado. Rode `php artisan dojo:workspace-init`.');
        }

        $conn = config('database.connections.'.config('dojo.sql_connection', 'dojo_sql'));
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $conn['host'], $conn['port'], $conn['database'], $conn['charset'] ?? 'utf8mb4'
        );

        $decoded = $this->runHarness('harness/run_sql_query.php', $solutionPath, [
            'dsn' => $dsn,
            'username' => $conn['username'],
            'password' => $conn['password'],
            'expected' => $exercise->expected_result ?? [],
            'ordered' => (bool) ($exercise->result_ordered ?? true),
        ]);

        if ($decoded === null || ! array_key_exists('ok', $decoded)) {
            return $this->error('A consulta demorou demais ou travou. Revise e rode de novo.');
        }

        $ok = (bool) ($decoded['ok'] ?? false);
        $match = (bool) ($decoded['match'] ?? false);

        return [
            'ok' => $ok,
            'error' => $decoded['error'] ?? null,
            'cases' => [],
            'sql' => [
                'columns' => $decoded['columns'] ?? [],
                'expected_rows' => $decoded['expected_rows'] ?? [],
                'got_rows' => $decoded['got_rows'] ?? [],
                'match' => $match,
                'message' => $decoded['message'] ?? null,
            ],
            'passed' => $ok && $match,
        ];
    }

    /**
     * Tipos Laravel (artisan_command, http_endpoint, livewire_component):
     * copia a solução do aluno e o teste do exercício para o app-sandbox
     * descartável e roda o PHPUnit num subprocesso isolado, com timeout.
     */
    protected function runLaravelTest(Exercise $exercise): array
    {
        $solutionPath = $exercise->absoluteWorkspacePath();

        if (! File::exists($solutionPath)) {
            return $this->error('Arquivo da solução não encontrado. Rode `php artisan dojo:workspace-init`.');
        }

        if (blank($exercise->test_code)) {
            return $this->error('Este exercício não tem teste configurado.');
        }

        $appSlot = base_path('sandbox/app/Solucao.php');
        $testSlot = base_path('sandbox/tests/Feature/SolucaoTest.php');
        $junit = tempnam(sys_get_temp_dir(), 'dojo_junit_');

        File::put($appSlot, File::get($solutionPath));
        File::put($testSlot, $exercise->test_code);

        try {
            $result = Process::timeout((int) config('dojo.laravel_timeout', 30))
                ->path(base_path())
                ->run([
                    config('dojo.php_binary'),
                    base_path('vendor/bin/phpunit'),
                    '-c', base_path('sandbox/phpunit.xml'),
                    '--log-junit', $junit,
                ]);
        } catch (\Throwable $e) {
            $this->cleanupSandbox($appSlot, $testSlot, $junit);

            return $this->error('Seu código demorou demais ou travou. Revise e rode de novo.');
        }

        $cases = $this->parseJunit($junit);
        $this->cleanupSandbox($appSlot, $testSlot, $junit);

        if ($cases === null || $cases === []) {
            return $this->error(
                'Não consegui rodar os testes — provavelmente há um erro de sintaxe na sua solução. Revise e rode de novo.'
            );
        }

        return [
            'ok' => true,
            'error' => null,
            'cases' => $cases,
            'sql' => null,
            'passed' => collect($cases)->every(fn ($c) => $c['ok']),
        ];
    }

    /**
     * Extrai os casos de um arquivo JUnit XML. Devolve null se ilegível.
     *
     * @return array<int, array{n:int,input:string,expected:string,got:string,ok:bool}>|null
     */
    protected function parseJunit(string $path): ?array
    {
        if (! File::exists($path)) {
            return null;
        }

        $xml = @simplexml_load_string(File::get($path));
        if ($xml === false) {
            return null;
        }

        $cases = [];
        $n = 0;
        foreach ($xml->xpath('//testcase') ?: [] as $tc) {
            $n++;
            $ok = ! isset($tc->failure) && ! isset($tc->error);
            $raw = trim((string) ($tc->failure ?? $tc->error ?? ''));

            $cases[] = [
                'n' => $n,
                'input' => (string) $tc['name'],
                'expected' => 'teste passa',
                'got' => $ok ? 'ok' : $this->summarizeFailure($raw),
                'ok' => $ok,
            ];
        }

        return $cases;
    }

    /**
     * Resume a mensagem de falha do PHPUnit (sem stack trace / caminhos).
     */
    protected function summarizeFailure(string $raw): string
    {
        $useful = [];
        foreach (preg_split('/\r?\n/', $raw) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (str_starts_with($line, '/') || str_contains($line, '.php:')) {
                break; // início do stack trace
            }
            if (str_contains($line, '::test')) {
                continue; // linha com o nome do teste
            }
            $useful[] = $line;
            if (count($useful) >= 2) {
                break;
            }
        }

        return $useful !== [] ? implode(' — ', $useful) : 'falhou';
    }

    protected function cleanupSandbox(string $appSlot, string $testSlot, string $junit): void
    {
        File::delete([$appSlot, $testSlot, $junit]);
    }

    /**
     * Roda um harness em subprocesso com timeout. Devolve o JSON decodificado
     * ou null se falhou/estourou timeout.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|null
     */
    protected function runHarness(string $harness, string $solutionPath, array $payload): ?array
    {
        $payloadPath = tempnam(sys_get_temp_dir(), 'dojo_');
        File::put($payloadPath, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        try {
            $result = Process::timeout((int) config('dojo.timeout', 5))
                ->run([
                    config('dojo.php_binary'),
                    base_path($harness),
                    $solutionPath,
                    $payloadPath,
                ]);
        } catch (\Throwable $e) {
            File::delete($payloadPath);

            return null;
        }

        File::delete($payloadPath);

        if (! $result->successful()) {
            return null;
        }

        $decoded = json_decode(trim($result->output()), true);

        return is_array($decoded) ? $decoded : null;
    }

    protected function error(string $message): array
    {
        return ['ok' => false, 'error' => $message, 'cases' => [], 'sql' => null, 'passed' => false];
    }
}
