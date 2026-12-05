<?php

use App\Console\Commands\CleanExpiredJobs;
use App\Console\Commands\ScrapeAll;
use App\Console\Commands\ScrapeEthiojobs;
use App\Console\Commands\ScrapeReliefWeb;
use App\Console\Commands\ScrapeUNJobs;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        ScrapeAll::class,
        ScrapeReliefWeb::class,
        ScrapeEthiojobs::class,
        ScrapeUNJobs::class,
        CleanExpiredJobs::class,
    ])
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(function ($request, $e) {
            if ($request->is('api/*')) {
                return true;
            }

            return $request->expectsJson();
        });
    })->create();
