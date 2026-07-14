<?php

namespace App\Services;

use App\Models\AttemptLog;
use App\Models\Exercise;
use App\Models\ExerciseProgress;
use App\Models\Profile;
use Illuminate\Support\Facades\File;

/**
 * "Recomeçar do zero": faz backup, zera o PROGRESSO do aluno (nunca o conteúdo
 * dos exercícios) e restaura os arquivos do workspace aos stubs originais.
 *
 * Escopo estrito: tabelas de progresso do Dojo (exercise_progress, attempt_logs,
 * profile) e a pasta workspace/ do projeto. Sem SQL cru, sem DROP/TRUNCATE.
 */
class ResetProgress
{
    public function __construct(private Workspace $workspace) {}

    /**
     * Executa o reset completo. Devolve o caminho do backup criado.
     */
    public function run(): string
    {
        $backupDir = $this->backup();
        $this->zerarProgresso();
        $this->restaurarWorkspace();

        return $backupDir;
    }

    /**
     * Backup do estado atual em storage/app/dojo-backups/AAAAMMDD-HHMMSS/.
     */
    public function backup(): string
    {
        $dir = storage_path('app/dojo-backups/'.now()->format('Ymd-His'));
        File::ensureDirectoryExists($dir);

        $dump = [
            'gerado_em' => now()->toIso8601String(),
            'profile' => Profile::current()->toArray(),
            'exercise_progress' => ExerciseProgress::all()->toArray(),
            'attempt_logs' => AttemptLog::all()->toArray(),
        ];

        File::put(
            $dir.'/progresso.json',
            json_encode($dump, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        );

        $workspace = base_path('workspace');
        if (File::isDirectory($workspace)) {
            File::copyDirectory($workspace, $dir.'/workspace');
        }

        return $dir;
    }

    /**
     * Zera o progresso — apenas tabelas de progresso, via Eloquent.
     */
    protected function zerarProgresso(): void
    {
        ExerciseProgress::query()->delete();
        AttemptLog::query()->delete();

        Profile::current()->update([
            'total_xp' => 0,
            'level' => 1,
            'streak' => 0,
            'longest_streak' => 0,
            'last_active_date' => null,
        ]);
    }

    /**
     * Reescreve cada solucao.php|.sql com o starter_code original.
     */
    protected function restaurarWorkspace(): void
    {
        foreach (Exercise::all() as $exercise) {
            $this->workspace->reset($exercise);
        }
    }
}
