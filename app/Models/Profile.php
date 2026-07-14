<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    protected $table = 'profile';

    protected $guarded = [];

    protected $casts = [
        'total_xp' => 'integer',
        'level' => 'integer',
        'streak' => 'integer',
        'longest_streak' => 'integer',
        'last_active_date' => 'date',
    ];

    /**
     * Perfil único do app (usuário único). Cria se não existir.
     */
    public static function current(): self
    {
        return static::firstOrCreate([], [
            'total_xp' => 0,
            'level' => 1,
            'streak' => 0,
            'longest_streak' => 0,
            'mode' => 'facil',
        ]);
    }
}
