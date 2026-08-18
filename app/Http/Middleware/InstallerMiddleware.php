<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class InstallerMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        // If the app is already installed, skip installer routes
        if ($this->isInstalled() && $request->is('install*')) {
            return redirect('/');
        }

        // If the app is NOT installed and user is NOT on installer, redirect
        if (!$this->isInstalled() && !$request->is('install*')) {
            return redirect('/install');
        }

        return $next($request);
    }

    protected function isInstalled(): bool
    {
        return File::exists(storage_path('installed'));
    }
}
