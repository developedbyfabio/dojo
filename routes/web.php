<?php

use App\Livewire\Dashboard;
use App\Livewire\ExercisePlay;
use Illuminate\Support\Facades\Route;

Route::get('/', Dashboard::class)->name('dashboard');
Route::get('/exercicio/{slug}', ExercisePlay::class)
    ->where('slug', '.*')
    ->name('exercise');
