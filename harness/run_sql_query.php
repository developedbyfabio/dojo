<?php

/**
 * Harness de execução isolada — tipo `sql_query`.
 *
 * PHP puro, SEM Laravel. Roda a consulta SQL do aluno contra o banco de
 * exercício `dojo_sql` usando um usuário SOMENTE LEITURA (SELECT). Assim,
 * mesmo que o aluno escreva algo destrutivo (DROP/DELETE), o banco recusa —
 * nada é danificado. O timeout externo (Process::timeout) barra consultas
 * lentas. Roda sempre em subprocesso separado.
 *
 * Uso:  php run_sql_query.php <caminho/solucao.sql> <caminho/payload.json>
 *
 * payload.json: {
 *   "dsn": "...", "username": "...", "password": "...",
 *   "expected": [ {col: val, ...}, ... ],
 *   "ordered": true|false
 * }
 *
 * Saída (stdout): APENAS um JSON:
 * { "ok": bool, "error": string|null, "match": bool,
 *   "columns": [...], "expected_rows": [...], "got_rows": [...], "message": ?string }
 */

ini_set('display_errors', '0');
error_reporting(0);

const FLOAT_TOLERANCE = 0.000001;
const MAX_ROWS = 1000;

function dojo_out(array $data): void
{
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit(0);
}

function dojo_fail(string $message): void
{
    dojo_out([
        'ok' => false,
        'error' => $message,
        'match' => false,
        'columns' => [],
        'expected_rows' => [],
        'got_rows' => [],
        'message' => null,
    ]);
}

/** Compara uma célula: numérico com tolerância, senão string. */
function dojo_cell_equals($a, $b): bool
{
    if ($a === null || $b === null) {
        return $a === $b;
    }
    if (is_numeric($a) && is_numeric($b)) {
        return abs(((float) $a) - ((float) $b)) < FLOAT_TOLERANCE;
    }

    return (string) $a === (string) $b;
}

/** Normaliza uma linha para comparação/ordenação estável. */
function dojo_norm_row(array $row): string
{
    $copy = [];
    foreach ($row as $k => $v) {
        $copy[(string) $k] = $v === null ? null : (is_numeric($v) ? (float) $v : (string) $v);
    }
    ksort($copy);

    return json_encode($copy, JSON_UNESCAPED_UNICODE);
}

function dojo_rows_equal(array $a, array $b): bool
{
    // mesmas chaves (colunas)?
    $ka = array_keys($a);
    $kb = array_keys($b);
    sort($ka);
    sort($kb);
    if ($ka !== $kb) {
        return false;
    }
    foreach ($ka as $col) {
        if (! dojo_cell_equals($a[$col], $b[$col])) {
            return false;
        }
    }

    return true;
}

// ---- Argumentos -----------------------------------------------------------

$solutionPath = $argv[1] ?? null;
$payloadPath = $argv[2] ?? null;

if (! $solutionPath || ! $payloadPath || ! is_file($solutionPath) || ! is_file($payloadPath)) {
    dojo_fail('Não foi possível localizar os arquivos de execução. Tente rodar de novo.');
}

$payload = json_decode(file_get_contents($payloadPath), true);
$expected = $payload['expected'] ?? [];
$ordered = (bool) ($payload['ordered'] ?? true);

$sql = file_get_contents($solutionPath);

// Remove comentários de linha (-- ...) e espaços para checar se há consulta.
$semComentarios = preg_replace('/^\s*--.*$/m', '', $sql);
if (trim((string) $semComentarios) === '') {
    dojo_fail('Escreva sua consulta SQL no arquivo antes de rodar.');
}

// ---- Executa contra o banco read-only -------------------------------------

try {
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 4,
    ];
    if (defined('PDO::MYSQL_ATTR_MULTI_STATEMENTS')) {
        $options[PDO::MYSQL_ATTR_MULTI_STATEMENTS] = false;
    }

    $pdo = new PDO($payload['dsn'], $payload['username'], $payload['password'], $options);

    $stmt = $pdo->query($sql);
    $got = [];
    while (($row = $stmt->fetch()) !== false) {
        $got[] = $row;
        if (count($got) > MAX_ROWS) {
            dojo_fail('Sua consulta devolveu linhas demais (mais de '.MAX_ROWS.'). Refine com WHERE/LIMIT.');
        }
    }
} catch (\Throwable $e) {
    dojo_fail('Erro ao executar seu SQL: '.$e->getMessage());
}

// ---- Compara --------------------------------------------------------------

$columns = ! empty($got) ? array_keys($got[0]) : (! empty($expected) ? array_keys($expected[0]) : []);

$expCmp = $expected;
$gotCmp = $got;

if (! $ordered) {
    usort($expCmp, fn ($a, $b) => strcmp(dojo_norm_row($a), dojo_norm_row($b)));
    usort($gotCmp, fn ($a, $b) => strcmp(dojo_norm_row($a), dojo_norm_row($b)));
}

$match = count($expCmp) === count($gotCmp);
if ($match) {
    foreach ($expCmp as $i => $row) {
        if (! dojo_rows_equal($row, $gotCmp[$i])) {
            $match = false;
            break;
        }
    }
}

$message = null;
if (! $match) {
    if (count($got) !== count($expected)) {
        $message = 'Número de linhas diferente: esperado '.count($expected).', recebido '.count($got).'.';
    } else {
        $message = 'As linhas não batem com o esperado.'.($ordered ? ' A ordem também conta neste exercício.' : '');
    }
}

dojo_out([
    'ok' => true,
    'error' => null,
    'match' => $match,
    'columns' => $columns,
    'expected_rows' => $expected,
    'got_rows' => $got,
    'message' => $message,
]);
