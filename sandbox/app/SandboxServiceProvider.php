<?php

namespace Sandbox;

use Illuminate\Console\Command;
use Illuminate\Support\ServiceProvider;

class SandboxServiceProvider extends ServiceProvider
{
    /**
     * Registra o comando do aluno apenas quando o exercício atual é do tipo
     * artisan_command (a classe Sandbox\Solucao existe e é um Command).
     */
    public function boot(): void
    {
        // Envolto em try/catch: se a solução do aluno tiver erro de sintaxe, o
        // autoload lança e não pode derrubar o boot — o erro aparece no teste.
        try {
            if (class_exists(Solucao::class) && is_subclass_of(Solucao::class, Command::class)) {
                $this->commands([Solucao::class]);
            }
        } catch (\Throwable $e) {
            // ignora: exercício não-artisan ou erro que o teste vai reportar
        }
    }
}
