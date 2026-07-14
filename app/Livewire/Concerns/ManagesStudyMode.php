<?php

namespace App\Livewire\Concerns;

use App\Models\Profile;

/**
 * Modo de estudo persistido no perfil: 'facil' (mostra tags + exemplo) ou
 * 'dificil' (só o enunciado). Usado por Dashboard e ExercisePlay.
 */
trait ManagesStudyMode
{
    public string $mode = 'facil';

    public function mountManagesStudyMode(): void
    {
        $this->mode = Profile::current()->mode ?? 'facil';
    }

    public function toggleMode(): void
    {
        $profile = Profile::current();
        $profile->mode = $profile->mode === 'facil' ? 'dificil' : 'facil';
        $profile->save();

        $this->mode = $profile->mode;
    }

    public function isFacil(): bool
    {
        return $this->mode === 'facil';
    }
}
