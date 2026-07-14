<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

/*
 * App-sandbox descartável: um Laravel mínimo, isolado do app principal, onde o
 * código Laravel do aluno (Sandbox\Solucao) é executado apenas por testes,
 * sempre num subprocesso separado. Reusa o vendor/ do app principal.
 */

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
