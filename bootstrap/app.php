<?php

use App\Http\Middleware\CheckRecordAccess;
use App\Http\Middleware\Cors;
use App\Http\Middleware\PermissionActionsMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up'
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->prepend(Cors::class);

        $middleware->api(append: [
            \Illuminate\Routing\Middleware\SubstituteBindings::class, //Added for permissions
        ]);

        //Added alias for permissions
        $middleware->alias([
            'permission' => PermissionMiddleware::class,
            'role' => RoleMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'permission.actions' => PermissionActionsMiddleware::class,
            'record.access' => CheckRecordAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->renderable(function (Throwable $exception, $request) {
            if ($request->is('api/*') || $request->wantsJson()) {
                return exceptionErrors($exception);
            }
        });
    })->create();
