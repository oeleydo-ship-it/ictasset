<?php

namespace App\Http\Middleware;

use App\Services\InstallationStatusService;
use Closure;
use Illuminate\Http\Request;

class InstallerMiddleware
{
    public function __construct(protected InstallationStatusService $installationStatus) {}

    public function handle(Request $request, Closure $next)
    {
        // If the app is already installed, skip installer routes
        if ($this->isInstalled() && $request->is('install*')) {
            return redirect('/');
        }

        // If the app is NOT installed and user is NOT on installer, redirect
        if (! $this->isInstalled() && ! $request->is('install*')) {
            return redirect('/install');
        }

        return $next($request);
    }

    protected function isInstalled(): bool
    {
        return $this->installationStatus->isInstalled();
    }
}
