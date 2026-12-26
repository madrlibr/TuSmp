<?php

use App\Http\Middleware\EnsureUserHasModulePermission;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\HandleExceptions;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'permission' => EnsureUserHasModulePermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('absensi:auto-alpa')->everyMinute();
        $schedule->command('absensi:notifikasi-orang-tua')->dailyAt('16:00');
    })->create();

// Prevent PHP 8.6 deprecation noise during Laravel's HandleExceptions bootstrap before display_errors is turned off.
$app->beforeBootstrapping(
    HandleExceptions::class,
    function (Application $app) {
        if (! $app->environment('testing')) {
            ini_set('display_errors', 'Off');
        }
    }
);

return $app;
