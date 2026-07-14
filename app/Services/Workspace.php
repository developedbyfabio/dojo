<?php

namespace App\Services;

use App\Models\Exercise;
use Illuminate\Support\Facades\File;

class Workspace
{
    /**
     * Garante que o solucao.php do exercício exista.
     * Não sobrescreve se já existir, a menos que $force seja true.
     *
     * @return bool True se o arquivo foi (re)escrito.
     */
    public function ensure(Exercise $exercise, bool $force = false): bool
    {
        $path = $exercise->absoluteWorkspacePath();

        if (File::exists($path) && ! $force) {
            return false;
        }

        File::ensureDirectoryExists(dirname($path));
        File::put($path, $this->starter($exercise));

        return true;
    }

    /**
     * Reescreve o solucao.php com o stub original.
     */
    public function reset(Exercise $exercise): void
    {
        $this->ensure($exercise, force: true);
    }

    /**
     * Conteúdo atual do solucao.php (garante que exista antes).
     */
    public function read(Exercise $exercise): string
    {
        $this->ensure($exercise);

        return File::get($exercise->absoluteWorkspacePath());
    }

    protected function starter(Exercise $exercise): string
    {
        $default = $exercise->type === 'sql_query'
            ? "-- escreva sua consulta SQL aqui\n"
            : "<?php\n";

        $code = $exercise->starter_code ?? $default;

        return rtrim($code)."\n";
    }
}
