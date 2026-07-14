<?php

namespace App\Console\Commands;

use App\Models\Exercise;
use App\Services\Workspace;
use Illuminate\Console\Command;

class WorkspaceInit extends Command
{
    protected $signature = 'dojo:workspace-init {--force : Sobrescreve solucao.php existente pelo starter_code}';

    protected $description = 'Cria o solucao.php de cada exercício a partir do starter_code (sem sobrescrever, exceto com --force).';

    public function handle(Workspace $workspace): int
    {
        $created = 0;
        $skipped = 0;

        foreach (Exercise::all() as $exercise) {
            if ($workspace->ensure($exercise, force: (bool) $this->option('force'))) {
                $created++;
                $this->line("  criado  {$exercise->workspacePath()}");
            } else {
                $skipped++;
            }
        }

        $this->info("Workspace pronto: {$created} arquivo(s) criado(s), {$skipped} já existente(s).");

        return self::SUCCESS;
    }
}
