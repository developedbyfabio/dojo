<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExerciseProgress extends Model
{
    protected $table = 'exercise_progress';

    protected $guarded = [];

    protected $casts = [
        'completed' => 'boolean',
        'completed_at' => 'datetime',
        'attempts' => 'integer',
        'hints_used' => 'integer',
    ];

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }
}
