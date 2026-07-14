<?php

/**
 * Harness de execução isolada — tipo `php_function`.
 *
 * PHP puro, SEM Laravel. Roda SEMPRE num subprocesso separado (ver
 * App\Services\CodeRunner), com timeout imposto de fora. Um erro de sintaxe,
 * exceção ou loop do aluno não pode derrubar o app: aqui tudo vira JSON.
 *
 * Uso:  php run_php_function.php <caminho/solucao.php> <caminho/payload.json>
 *
 * payload.json: { "function_name": "...", "test_cases": [ {"args":[...],"expected":...}, ... ] }
 *
 * Saída (stdout): APENAS um JSON no formato:
 * { "ok": bool, "error": string|null, "cases": [ {"n","input","expected","got","ok"} ] }
 */

// Nunca deixar warning/erro do PHP vazar para o stdout e corromper o JSON.
ini_set('display_errors', '0');
ini_set('log_errors', '0');
error_reporting(0);
// Limite de memória defensivo (o loop infinito é barrado pelo timeout externo).
@ini_set('memory_limit', '128M');

const FLOAT_TOLERANCE = 0.0001;

/**
 * Formata um valor de forma legível para exibição.
 */
function dojo_format($value): string
{
    if (is_bool($value)) {
        return $value ? 'true' : 'false';
    }
    if (is_null($value)) {
        return 'null';
    }
    if (is_string($value)) {
        return '"'.$value.'"';
    }
    if (is_array($value)) {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    if (is_float($value)) {
        // Evita "5" para 5.0; mantém legível.
        $s = (string) $value;

        return str_contains($s, '.') || str_contains($s, 'E') || str_contains($s, 'e')
            ? $s
            : $s.'.0';
    }

    return (string) $value;
}

/**
 * Compara esperado x recebido. Floats com tolerância; demais com ===.
 */
function dojo_equals($expected, $got): bool
{
    if ((is_float($expected) || is_float($got)) && is_numeric($expected) && is_numeric($got)) {
        return abs(((float) $expected) - ((float) $got)) < FLOAT_TOLERANCE;
    }

    return $expected === $got;
}

function dojo_fail(string $message): void
{
    echo json_encode([
        'ok' => false,
        'error' => $message,
        'cases' => [],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit(0);
}

// ---- Argumentos -----------------------------------------------------------

$solutionPath = $argv[1] ?? null;
$payloadPath = $argv[2] ?? null;

if (! $solutionPath || ! $payloadPath || ! is_file($solutionPath) || ! is_file($payloadPath)) {
    dojo_fail('Não foi possível localizar os arquivos de execução. Tente rodar de novo.');
}

$payload = json_decode(file_get_contents($payloadPath), true);
$functionName = $payload['function_name'] ?? null;
$testCases = $payload['test_cases'] ?? [];

if (! $functionName) {
    dojo_fail('Exercício sem nome de função definido.');
}

// ---- Carrega o código do aluno --------------------------------------------

try {
    ob_start();
    require $solutionPath;
    ob_end_clean();
} catch (\ParseError $e) {
    ob_end_clean();
    dojo_fail('Erro de sintaxe no seu código: '.$e->getMessage());
} catch (\Throwable $e) {
    ob_end_clean();
    dojo_fail('Seu código falhou ao carregar: '.$e->getMessage());
}

if (! function_exists($functionName)) {
    dojo_fail("função `{$functionName}` não encontrada — confira o nome (e se salvou o arquivo).");
}

// ---- Roda os casos de teste -----------------------------------------------

$cases = [];
$n = 0;

foreach ($testCases as $case) {
    $n++;
    $args = $case['args'] ?? [];
    $expected = $case['expected'] ?? null;

    $argsLabel = implode(', ', array_map('dojo_format', $args));
    $input = "{$functionName}({$argsLabel})";

    try {
        ob_start();
        $got = call_user_func_array($functionName, $args);
        ob_end_clean();

        $ok = dojo_equals($expected, $got);

        $cases[] = [
            'n' => $n,
            'input' => $input,
            'expected' => dojo_format($expected),
            'got' => dojo_format($got),
            'ok' => $ok,
        ];
    } catch (\Throwable $e) {
        if (ob_get_level() > 0) {
            ob_end_clean();
        }
        $cases[] = [
            'n' => $n,
            'input' => $input,
            'expected' => dojo_format($expected),
            'got' => 'erro: '.$e->getMessage(),
            'ok' => false,
        ];
    }
}

echo json_encode([
    'ok' => true,
    'error' => null,
    'cases' => $cases,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit(0);
