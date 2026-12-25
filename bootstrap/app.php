<?php

use App\Http\Middleware\ConvertEmptyStringsExceptRawEvidence;
use App\Http\Middleware\EnsureSqliteNotRestoring;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(EnsureSqliteNotRestoring::class);
        $middleware->trimStrings(except: [
            'raw_answer',
            'raw_transcript',
            'tasks.task_1.raw_answer',
            'tasks.task_2.raw_answer',
            'parts.1.raw_transcript',
            'parts.2.raw_transcript',
            'parts.3.raw_transcript',
        ]);
        $middleware->replace(
            ConvertEmptyStringsToNull::class,
            ConvertEmptyStringsExceptRawEvidence::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
