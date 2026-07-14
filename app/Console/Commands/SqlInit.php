<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SqlInit extends Command
{
    protected $signature = 'dojo:sql-init';

    protected $description = 'Monta o banco de exercícios SQL (dojo_sql): cria as tabelas se não existirem e semeia os dados. Idempotente e não-destrutivo (sem DROP/DELETE).';

    /**
     * Conexão privilegiada usada só para montar o schema/seed.
     * O código do aluno NUNCA usa esta conexão (usa a read-only dojo_sql).
     */
    protected string $conn = 'dojo_sql_admin';

    public function handle(): int
    {
        $this->createSchema();
        $this->seed();

        $this->info('Banco de exercícios SQL pronto (dojo_sql).');

        return self::SUCCESS;
    }

    protected function createSchema(): void
    {
        $db = DB::connection($this->conn);

        $db->statement('CREATE TABLE IF NOT EXISTS clientes (
            id INT PRIMARY KEY,
            nome VARCHAR(60) NOT NULL,
            cidade VARCHAR(60) NOT NULL,
            idade INT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        $db->statement('CREATE TABLE IF NOT EXISTS produtos (
            id INT PRIMARY KEY,
            nome VARCHAR(60) NOT NULL,
            preco DECIMAL(8,2) NOT NULL,
            categoria VARCHAR(40) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        $db->statement('CREATE TABLE IF NOT EXISTS pedidos (
            id INT PRIMARY KEY,
            cliente_id INT NOT NULL,
            produto_id INT NOT NULL,
            quantidade INT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    protected function seed(): void
    {
        $db = DB::connection($this->conn);

        // upsert por id => idempotente e não-destrutivo.
        $db->table('clientes')->upsert([
            ['id' => 1, 'nome' => 'Ana',   'cidade' => 'Sao Paulo',      'idade' => 30],
            ['id' => 2, 'nome' => 'Bruno', 'cidade' => 'Rio de Janeiro', 'idade' => 25],
            ['id' => 3, 'nome' => 'Caio',  'cidade' => 'Sao Paulo',      'idade' => 40],
            ['id' => 4, 'nome' => 'Duda',  'cidade' => 'Belo Horizonte', 'idade' => 22],
            ['id' => 5, 'nome' => 'Eva',   'cidade' => 'Rio de Janeiro', 'idade' => 35],
        ], ['id'], ['nome', 'cidade', 'idade']);

        $db->table('produtos')->upsert([
            ['id' => 1, 'nome' => 'Teclado', 'preco' => 150.00, 'categoria' => 'perifericos'],
            ['id' => 2, 'nome' => 'Mouse',   'preco' => 80.00,  'categoria' => 'perifericos'],
            ['id' => 3, 'nome' => 'Monitor', 'preco' => 900.00, 'categoria' => 'telas'],
            ['id' => 4, 'nome' => 'Cadeira', 'preco' => 700.00, 'categoria' => 'moveis'],
            ['id' => 5, 'nome' => 'Headset', 'preco' => 250.00, 'categoria' => 'perifericos'],
        ], ['id'], ['nome', 'preco', 'categoria']);

        $db->table('pedidos')->upsert([
            ['id' => 1, 'cliente_id' => 1, 'produto_id' => 1, 'quantidade' => 2],
            ['id' => 2, 'cliente_id' => 1, 'produto_id' => 3, 'quantidade' => 1],
            ['id' => 3, 'cliente_id' => 2, 'produto_id' => 2, 'quantidade' => 3],
            ['id' => 4, 'cliente_id' => 3, 'produto_id' => 4, 'quantidade' => 1],
            ['id' => 5, 'cliente_id' => 5, 'produto_id' => 5, 'quantidade' => 2],
        ], ['id'], ['cliente_id', 'produto_id', 'quantidade']);
    }
}
