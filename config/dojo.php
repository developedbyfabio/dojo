<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Execução do código do aluno (harness)
    |--------------------------------------------------------------------------
    |
    | Binário PHP usado para rodar o código do aluno em subprocesso isolado,
    | e o timeout em segundos. O harness NUNCA roda no processo do Laravel.
    |
    */

    'php_binary' => env('DOJO_PHP_BINARY', PHP_BINARY),

    'timeout' => (int) env('DOJO_TIMEOUT', 5),

    // Timeout maior para os tipos Laravel (boot do sandbox + PHPUnit).
    'laravel_timeout' => (int) env('DOJO_LARAVEL_TIMEOUT', 30),

    // Tolerância na comparação de floats.
    'float_tolerance' => 0.0001,

    /*
    |--------------------------------------------------------------------------
    | Gamificação (fórmulas ajustáveis)
    |--------------------------------------------------------------------------
    */

    // XP ganho ao concluir um exercício = difficulty * xp_per_difficulty.
    'xp_per_difficulty' => 10,

    // XP acumulado necessário para ALCANÇAR o nível L:
    //   100 * (L - 1) * L / 2
    // => nível 2 aos 100, nível 3 aos 300, nível 4 aos 600...
    'level_base_xp' => 100,

    // Meta diária: quantos exercícios concluir por dia.
    'daily_goal' => (int) env('DOJO_DAILY_GOAL', 3),

    // Modo dev: libera todos os exercícios (ignora o desbloqueio linear).
    // Só para testar. Deixe false no uso normal.
    'unlock_all' => (bool) env('DOJO_UNLOCK_ALL', false),

    /*
    |--------------------------------------------------------------------------
    | Exercícios SQL (tipo sql_query)
    |--------------------------------------------------------------------------
    |
    | Conexão do banco de exercício isolado (somente leitura). Configurada em
    | config/database.php sob o nome 'dojo_sql'. O aluno escreve SELECTs contra
    | esse banco; o usuário só tem permissão de SELECT, então nada destrutivo
    | do aluno tem efeito.
    |
    */

    'sql_connection' => 'dojo_sql',

];
