<?php

use App\Http\Middleware\EnsurePlanFeature;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsureSystemAdmin;
use App\Http\Middleware\EnsureWorkspaceActive;
use App\Http\Middleware\InstallerMiddleware;
use App\Http\Middleware\PermissionMiddleware;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SetCurrentWorkspace;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'installed' => InstallerMiddleware::class,
            'platform.admin' => EnsurePlatformAdmin::class,
            'workspace' => SetCurrentWorkspace::class,
            'workspace.active' => EnsureWorkspaceActive::class,
            'feature' => EnsurePlanFeature::class,
            'system.admin' => EnsureSystemAdmin::class,
        ]);

        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: SetCurrentWorkspace::class,
        );

        $middleware->validateCsrfTokens(except: [
            'install/*',
            'stripe/webhook',
        ]);

        $trustedProxies = env('TRUSTED_PROXIES');
        if (is_string($trustedProxies) && trim($trustedProxies) !== '') {
            $middleware->trustProxies(
                at: trim($trustedProxies) === '*'
                    ? '*'
                    : array_map('trim', explode(',', $trustedProxies))
            );
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (HttpException $e, Request $request) {
            $status = $e->getStatusCode();

            if (in_array($status, [401, 403, 404, 500]) && ! $request->expectsJson()) {
                $view = "errors.{$status}";

                if (! view()->exists($view)) {
                    return null; // fall through to default
                }

                // If user is authenticated, use normal app layout; otherwise use minimal
                $isAuthenticated = false;
                try {
                    $isAuthenticated = auth()->check();
                } catch (Throwable) {
                    $isAuthenticated = false;
                }

                if (! $isAuthenticated && in_array($status, [403, 404, 500])) {
                    return response()->view("errors.guest-{$status}", ['exception' => $e], $status);
                }

                return response()->view($view, ['exception' => $e], $status);
            }
        });
    })->create();
