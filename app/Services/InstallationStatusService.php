<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Throwable;

class InstallationStatusService
{
    /**
     * Environment variables indicating PaaS, managed Git deployment, or container platforms.
     *
     * @var array<int, string>
     */
    private const ZERO_DOWNTIME_ENV_KEYS = [
        'LARAVEL_CLOUD',
        'LARAVEL_CLOUD_ENVIRONMENT',
        'LARAVEL_CLOUD_DEPLOYMENT_ID',
        'LARAVEL_CLOUD_APPLICATION_ID',
        'PLOI_DEPLOY',
        'PLOI_SITE_ID',
        'PLOI_SERVER_ID',
        'FORGE_SITE_ID',
        'FORGE_SERVER_ID',
        'FORGE_DEPLOY_AUTHOR',
        'COOLIFY_APP_ID',
        'COOLIFY_FQDN',
        'COOLIFY_URL',
        'RAILWAY_ENVIRONMENT',
        'RAILWAY_PROJECT_ID',
        'RENDER',
        'RENDER_SERVICE_ID',
        'FLY_APP_NAME',
        'DYNO',
        'KUBERNETES_SERVICE_HOST',
        'VERCEL',
        'DOKPLOY_PROJECT_NAME',
        'UPENTRA_APP_ID',
        'UPENTRA_DEPLOYMENT_ID',
    ];

    public function __construct(protected HostingEnvironmentService $envService) {}

    /**
     * Determine whether the application should be treated as installed.
     *
     * @param  array<string, mixed>|null  $server
     */
    public function isInstalled(?array $server = null, ?string $basePath = null, bool $checkDatabase = true): bool
    {
        return ! $this->shouldRunInstaller($server, $basePath, $checkDatabase);
    }

    /**
     * Determine whether the web installer wizard should activate.
     *
     * @param  array<string, mixed>|null  $server
     */
    public function shouldRunInstaller(?array $server = null, ?string $basePath = null, bool $checkDatabase = true): bool
    {
        if (File::exists(storage_path('installed'))) {
            return false;
        }

        if ($this->parseNullableBool(config('app.installed')) === true) {
            return false;
        }

        $installerEnabled = $this->parseNullableBool(config('app.installer_enabled'));

        if ($installerEnabled === false) {
            return false;
        }

        if ($installerEnabled === true) {
            return ! ($checkDatabase && $this->isDatabaseAlreadyInstalled());
        }

        if ($this->isZeroDowntimeOrGitDeployment($server, $basePath)) {
            return false;
        }

        if (! $this->isControlPanel($server, $basePath)) {
            return false;
        }

        if ($checkDatabase && $this->isDatabaseAlreadyInstalled()) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the environment matches a hosting control panel.
     *
     * @param  array<string, mixed>|null  $server
     */
    public function isControlPanel(?array $server = null, ?string $basePath = null): bool
    {
        return $this->envService->detectPanel($server, $basePath)['key'] !== 'vps';
    }

    /**
     * Detect zero-downtime release directories, Git deployments, PaaS, or containers.
     *
     * @param  array<string, mixed>|null  $server
     */
    public function isZeroDowntimeOrGitDeployment(?array $server = null, ?string $basePath = null): bool
    {
        $rawPath = str_replace('\\', '/', $basePath ?? base_path());
        $paths = [$rawPath];

        if ($basePath === null) {
            if (is_link(base_path())) {
                return true;
            }

            $resolvedPath = str_replace('\\', '/', realpath(base_path()) ?: $rawPath);
            if ($resolvedPath !== $rawPath) {
                $paths[] = $resolvedPath;
            }
        }

        foreach ($paths as $path) {
            if (preg_match('#/releases/[^/]+#i', $path) === 1) {
                return true;
            }

            if (preg_match('#/(current|release)(/|$)#i', $path) === 1) {
                return true;
            }

            if (preg_match('#^/home/(ploi|forge|deployer)/#i', $path) === 1) {
                return true;
            }
        }

        $env = $server ?? array_merge($_ENV, $_SERVER);

        foreach (self::ZERO_DOWNTIME_ENV_KEYS as $key) {
            if (! array_key_exists($key, $env)) {
                continue;
            }

            $val = $env[$key];
            if ($val === null || $val === false) {
                continue;
            }

            $normalized = strtolower(trim((string) $val));
            if (! in_array($normalized, ['', '0', 'false', 'no', 'off'], true)) {
                return true;
            }
        }

        if ($server === null && $basePath === null && File::exists('/.dockerenv')) {
            return true;
        }

        return ! $this->isControlPanel($server, $basePath) && File::exists(rtrim($rawPath, '/').'/.git');
    }

    public function isWizardInProgress(): bool
    {
        return File::exists(storage_path('framework/installing'));
    }

    public function markWizardInProgress(): void
    {
        $path = storage_path('framework/installing');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, now()->toIso8601String());
    }

    public function clearWizardInProgress(): void
    {
        $path = storage_path('framework/installing');
        if (File::exists($path)) {
            File::delete($path);
        }
    }

    public function isDatabaseAlreadyInstalled(): bool
    {
        if ($this->isWizardInProgress()) {
            return false;
        }

        try {
            return Schema::hasTable('users') && DB::table('users')->exists();
        } catch (Throwable) {
            return false;
        }
    }

    public function needsInitialAdminSetup(): bool
    {
        if ($this->shouldRunInstaller(checkDatabase: false)) {
            return false;
        }

        try {
            return Schema::hasTable('users') && ! DB::table('users')->exists();
        } catch (Throwable) {
            return false;
        }
    }

    protected function parseNullableBool(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if ($value === null) {
            return null;
        }

        $normalized = strtolower(trim((string) $value));
        if ($normalized === '') {
            return null;
        }

        if (in_array($normalized, ['1', 'true', 'yes', 'on'], true)) {
            return true;
        }

        if (in_array($normalized, ['0', 'false', 'no', 'off'], true)) {
            return false;
        }

        return null;
    }
}
