<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'permission' => \App\Http\Middleware\PermissionMiddleware::class,
            'installed' => \App\Http\Middleware\InstallerMiddleware::class,
            'platform.admin' => \App\Http\Middleware\EnsurePlatformAdmin::class,
            'workspace' => \App\Http\Middleware\SetCurrentWorkspace::class,
            'workspace.active' => \App\Http\Middleware\EnsureWorkspaceActive::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'install/*',
            'stripe/webhook',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, \Illuminate\Http\Request $request) {
            $status = $e->getStatusCode();

            if (in_array($status, [401, 403, 404, 500]) && !$request->expectsJson()) {
                $view = "errors.{$status}";

                if (!view()->exists($view)) {
                    return null; // fall through to default
                }

                // If user is authenticated, use normal app layout; otherwise use minimal
                if (!auth()->check() && in_array($status, [403, 404, 500])) {
                    return response()->view("errors.guest-{$status}", ['exception' => $e], $status);
                }

                return response()->view($view, ['exception' => $e], $status);
            }
        });
    })->create();
