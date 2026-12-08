<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureTutorGroupSelected;
use App\Http\Middleware\ExpireInactiveSession;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Console\Scheduling\Schedule;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('tutorias:recordatorio-expediente')
            ->dailyAt('08:00')
            ->timezone('America/Mexico_City')
            ->withoutOverlapping();
        $schedule->command('tutorias:avanzar-alumnos')
            ->dailyAt('00:15')
            ->timezone('America/Mexico_City')
            ->withoutOverlapping();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureRole::class,
            'tutor.group' => EnsureTutorGroupSelected::class,
            'session.idle' => ExpireInactiveSession::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
