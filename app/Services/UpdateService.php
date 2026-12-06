<?php

namespace App\Services;

use App\Models\UpdateLog;
use App\Models\UpdateRelease;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class UpdateService
{
    protected string $basePath;

    protected string $backupDir;

    protected string $updateDir;

    protected UpdateSignatureService $signatureService;

    public function __construct()
    {
        $this->basePath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, base_path());
        $this->backupDir = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, storage_path('app/backups'));
        $this->updateDir = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, storage_path('app/updates'));
        $this->signatureService = app(UpdateSignatureService::class);

        File::ensureDirectoryExists($this->backupDir);
        File::ensureDirectoryExists($this->updateDir);
    }

    // ─── Check Remote Server ────────────────────────────────────────

    public function checkForUpdates(): array
    {
        $url = config('version.update_url').'/check';
        $licenseKey = config('version.license_key');
        $current = config('version.current');
        $product = config('version.product');
        $channel = config('version.channel');

        try {
            $response = Http::timeout(15)->post($url, [
                'product' => $product,
                'version' => $current,
                'license_key' => $licenseKey,
                'php_version' => PHP_VERSION,
                'domain' => request()->getHost(),
                'channel' => $channel,
            ]);

            if ($response->successful()) {
                $data = $response->json();

                return [
                    'available' => $data['update_available'] ?? false,
                    'version' => $data['latest_version'] ?? $current,
                    'changelog' => $data['changelog'] ?? '',
                    'download_url' => $data['download_url'] ?? '',
                    'size' => $data['file_size'] ?? 0,
                    'type' => $data['update_type'] ?? 'patch',
                    'min_php' => $data['min_php_version'] ?? '8.2',
                    'checksum' => $data['checksum'] ?? '',
                    'signature' => $data['signature'] ?? '',
                    'product' => $data['product'] ?? $product,
                    'channel' => $data['channel'] ?? $channel,
                    'description' => $data['description'] ?? '',
                    'error' => null,
                ];
            }

            return [
                'available' => false,
                'error' => 'Server responded with status '.$response->status(),
            ];
        } catch (\Throwable $e) {
            return [
                'available' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    // ─── Download from Remote ───────────────────────────────────────

    public function downloadUpdate(string $downloadUrl): array
    {
        try {
            $this->assertSafeDownloadUrl($downloadUrl);

            $targetPath = $this->updateDir.'/update_'.time().'_'.Str::random(8).'.zip';
            $response = Http::timeout(120)->withOptions(['sink' => $targetPath])->get($downloadUrl);

            if ($response->successful()) {
                return ['success' => true, 'path' => $targetPath];
            }

            if (File::exists($targetPath)) {
                File::delete($targetPath);
            }

            return ['success' => false, 'error' => 'Download failed with status '.$response->status()];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    // ─── Apply Update from Zip ──────────────────────────────────────

    public function applyUpdate(string $zipPath, string $newVersion, ?int $userId = null, array $verification = []): UpdateLog
    {
        $currentVersion = config('version.current');
        $extractDir = null;

        $log = UpdateLog::create([
            'version' => $newVersion,
            'previous_version' => $currentVersion,
            'source' => $verification['source'] ?? 'upload',
            'file_name' => basename($zipPath),
            'status' => 'applying',
            'applied_by' => $userId,
        ]);

        try {
            $verificationResult = $this->verifyPackageForUpdate($zipPath, $newVersion, $verification);
            $manifest = $verificationResult['manifest'];

            $backupPath = $this->createBackup($currentVersion);
            $log->update(['backup_path' => $backupPath]);

            $extractDir = $this->extractZip($zipPath);

            $log->update([
                'description' => $manifest['description'] ?? "Update to v{$newVersion}",
                'changelog' => $manifest['changelog'] ?? null,
                'type' => $manifest['type'] ?? 'patch',
            ]);

            Artisan::call('down', ['--secret' => Str::random(32)]);

            $filesUpdated = $this->copyFiles($extractDir);
            $log->update(['files_updated' => $filesUpdated]);

            $hasMigrations = $this->runMigrations($extractDir);
            $log->update(['migrations_run' => $hasMigrations]);

            $this->clearCaches();

            $this->updateVersionInEnv($newVersion);

            Artisan::call('up');

            $log->update([
                'status' => 'completed',
                'applied_at' => now(),
            ]);

            $this->cleanup($extractDir, $zipPath);

            return $log;
        } catch (\Throwable $e) {
            Log::error('Update failed: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            try {
                Artisan::call('up');
            } catch (\Throwable $ex) {
            }

            if ($extractDir) {
                $this->cleanup($extractDir, $zipPath);
            }

            $log->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            return $log;
        }
    }

    // ─── Rollback ───────────────────────────────────────────────────

    public function rollback(UpdateLog $log): bool
    {
        if (! $log->backup_path || ! File::exists($log->backup_path)) {
            return false;
        }

        try {
            Artisan::call('down', ['--secret' => Str::random(32)]);

            $zip = new ZipArchive;
            if ($zip->open($log->backup_path) === true) {
                $this->assertSafeZipArchive($zip);
                $zip->extractTo($this->basePath);
                $zip->close();
            }

            $this->updateVersionInEnv($log->previous_version);
            $this->clearCaches();

            Artisan::call('up');

            $log->update(['status' => 'rolled_back']);

            return true;
        } catch (\Throwable $e) {
            try {
                Artisan::call('up');
            } catch (\Throwable $ex) {
            }
            Log::error('Rollback failed: '.$e->getMessage());

            return false;
        }
    }

    // ─── Internal Helpers ───────────────────────────────────────────

    protected function createBackup(string $version): string
    {
        $backupFile = $this->backupDir."/backup_v{$version}_".date('Ymd_His').'.zip';
        $zip = new ZipArchive;

        if ($zip->open($backupFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Could not create backup archive');
        }

        $criticalDirs = ['app', 'config', 'database/migrations', 'resources/views', 'routes', 'public/css', 'public/js'];

        foreach ($criticalDirs as $dir) {
            $fullDir = $this->basePath.'/'.$dir;
            if (! File::isDirectory($fullDir)) {
                continue;
            }

            $files = File::allFiles($fullDir);
            foreach ($files as $file) {
                $relativePath = str_replace($this->basePath.DIRECTORY_SEPARATOR, '', $file->getPathname());
                $relativePath = str_replace('\\', '/', $relativePath);
                $zip->addFile($file->getPathname(), $relativePath);
            }
        }

        // Backup .env
        $envPath = $this->basePath.'/.env';
        if (File::exists($envPath)) {
            $zip->addFile($envPath, '.env');
        }

        $zip->close();

        return $backupFile;
    }

    protected function extractZip(string $zipPath): string
    {
        $zipPath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $zipPath);
        $extractDir = $this->updateDir.DIRECTORY_SEPARATOR.'extracted_'.time();
        File::ensureDirectoryExists($extractDir);

        $zip = new ZipArchive;
        $openResult = $zip->open($zipPath);
        if ($openResult !== true) {
            $errorMap = [
                ZipArchive::ER_NOZIP => 'not a valid ZIP archive',
                ZipArchive::ER_INCONS => 'archive is inconsistent or corrupted',
                ZipArchive::ER_MEMORY => 'not enough memory',
                ZipArchive::ER_NOENT => 'file not found',
                ZipArchive::ER_OPEN => 'could not open file',
                ZipArchive::ER_READ => 'read error',
                ZipArchive::ER_SEEK => 'seek error',
            ];
            $reason = $errorMap[$openResult] ?? "error code {$openResult}";
            throw new \RuntimeException("Could not open update zip file: {$reason}");
        }

        $this->assertSafeZipArchive($zip);

        if (! $zip->extractTo($extractDir)) {
            $zip->close();
            throw new \RuntimeException('Failed to extract update zip file to: '.$extractDir);
        }

        $zip->close();

        // If there's a single root folder, descend into it
        $items = File::directories($extractDir);
        if (count($items) === 1 && count(File::files($extractDir)) === 0) {
            return $items[0];
        }

        return $extractDir;
    }

    protected function readManifest(string $extractDir): array
    {
        $manifestPath = $extractDir.'/update.json';
        if (File::exists($manifestPath)) {
            $json = json_decode(File::get($manifestPath), true);

            return is_array($json) ? $json : [];
        }

        return [];
    }

    protected function readManifestFromZip(string $zipPath): array
    {
        if (! File::exists($zipPath)) {
            return [];
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            return [];
        }

        $manifest = [];
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $stat = $zip->statIndex($index);
            $name = $stat['name'] ?? '';
            if (strtolower(basename($name)) !== 'update.json') {
                continue;
            }

            $contents = $zip->getFromIndex($index);
            if ($contents === false) {
                continue;
            }

            $json = json_decode($contents, true);
            if (is_array($json)) {
                $manifest = $json;
                break;
            }
        }

        $zip->close();

        return $manifest;
    }

    public function verifyPackageForUpdate(string $zipPath, string $newVersion, array $verification = []): array
    {
        $manifest = $this->readManifestFromZip($zipPath);
        $metadata = array_merge(
            $manifest,
            array_filter($verification, static fn ($value) => $value !== null && $value !== '')
        );

        $product = $metadata['product'] ?? config('version.product');
        $version = $metadata['version'] ?? $newVersion;
        $checksum = $metadata['checksum'] ?? null;
        $signature = $metadata['signature'] ?? null;
        $hasVerificationMetadata = ! empty($checksum) && ! empty($signature);

        if ($version !== $newVersion) {
            throw new \RuntimeException('Update version mismatch between the selected version and package metadata.');
        }

        if (! $hasVerificationMetadata) {
            if (config('version.require_signed_updates', true)) {
                throw new \RuntimeException('Update package is missing required checksum and signature verification metadata.');
            }

            return [
                'manifest' => $manifest,
                'metadata' => $metadata,
                'verification' => ['valid' => true, 'checksum' => null, 'error' => null],
            ];
        }

        $result = $this->signatureService->verifyPackage($zipPath, $product, $version, $checksum, $signature);
        if (! $result['valid']) {
            throw new \RuntimeException($result['error'] ?? 'Update package verification failed.');
        }

        return [
            'manifest' => $manifest,
            'metadata' => $metadata,
            'verification' => $result,
        ];
    }

    protected function copyFiles(string $extractDir): int
    {
        $count = 0;
        $skipFiles = ['update.json', '.env', '.env.example', 'storage', 'vendor', 'node_modules', '.git'];

        $allFiles = File::allFiles($extractDir);

        foreach ($allFiles as $file) {
            $relativePath = str_replace($extractDir.DIRECTORY_SEPARATOR, '', $file->getPathname());
            $relativePath = str_replace('\\', '/', $relativePath);

            // Skip excluded files/dirs
            $skip = false;
            foreach ($skipFiles as $sf) {
                if (str_starts_with($relativePath, $sf)) {
                    $skip = true;
                    break;
                }
            }
            if ($skip) {
                continue;
            }

            $targetPath = $this->basePath.'/'.$relativePath;
            File::ensureDirectoryExists(dirname($targetPath));
            File::copy($file->getPathname(), $targetPath);
            $count++;
        }

        return $count;
    }

    protected function runMigrations(string $extractDir): bool
    {
        $migrationsDir = $extractDir.'/database/migrations';
        if (! File::isDirectory($migrationsDir) || count(File::files($migrationsDir)) === 0) {
            // Just run any pending migrations from the main app
            Artisan::call('migrate', ['--force' => true]);

            return false;
        }

        // Copy new migration files first (already done by copyFiles), then run
        Artisan::call('migrate', ['--force' => true]);

        return true;
    }

    protected function clearCaches(): void
    {
        $commands = ['config:clear', 'route:clear', 'view:clear', 'cache:clear'];
        foreach ($commands as $cmd) {
            try {
                Artisan::call($cmd);
            } catch (\Throwable $e) {
            }
        }
    }

    protected function updateVersionInEnv(string $newVersion): void
    {
        $envPath = $this->basePath.'/.env';
        if (! File::exists($envPath)) {
            return;
        }

        $sanitizedVersion = preg_replace('/[^A-Za-z0-9.\-_+]/', '', str_replace(["\r", "\n"], '', $newVersion)) ?: '1.0.0';
        $content = File::get($envPath);

        if (preg_match('/^APP_VERSION=.*/m', $content)) {
            $content = preg_replace_callback('/^APP_VERSION=.*/m', static fn (): string => "APP_VERSION={$sanitizedVersion}", $content);
        } else {
            $content .= "\nAPP_VERSION={$sanitizedVersion}\n";
        }

        $buildDate = date('Ymd');
        if (preg_match('/^APP_BUILD=.*/m', $content)) {
            $content = preg_replace_callback('/^APP_BUILD=.*/m', static fn (): string => "APP_BUILD={$buildDate}", $content);
        } else {
            $content .= "APP_BUILD={$buildDate}\n";
        }

        File::put($envPath, $content);
    }

    protected function assertSafeZipArchive(ZipArchive $zip): void
    {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === false || str_contains($name, "\0")) {
                throw new \RuntimeException('Update archive contains an invalid entry.');
            }

            $normalized = str_replace('\\', '/', $name);
            if (
                str_starts_with($normalized, '/')
                || preg_match('/^[A-Za-z]:/', $normalized)
                || in_array('..', explode('/', $normalized), true)
            ) {
                throw new \RuntimeException('Update archive contains an unsafe path: '.$name);
            }
        }
    }

    protected function assertSafeDownloadUrl(string $downloadUrl): void
    {
        $parsed = parse_url($downloadUrl);
        if (! is_array($parsed) || empty($parsed['scheme']) || empty($parsed['host'])) {
            throw new \RuntimeException('Invalid update download URL.');
        }

        if (! empty($parsed['user']) || ! empty($parsed['pass'])) {
            throw new \RuntimeException('Download URL must not include embedded credentials.');
        }

        $scheme = strtolower($parsed['scheme']);
        $host = strtolower(trim($parsed['host'], '[]'));
        $configuredHost = strtolower((string) parse_url((string) config('version.update_url'), PHP_URL_HOST));

        if ($scheme !== 'https' && ! ($scheme === 'http' && $configuredHost !== '' && $host === $configuredHost)) {
            throw new \RuntimeException('Update download URL must use HTTPS.');
        }

        if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new \RuntimeException('Update download URL cannot target internal hosts.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            if (! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new \RuntimeException('Update download URL cannot target private or reserved IP ranges.');
            }

            return;
        }

        $ips = @gethostbynamel($host);
        if (is_array($ips)) {
            foreach ($ips as $ip) {
                if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    throw new \RuntimeException('Update download URL resolved to a private or reserved IP address.');
                }
            }
        }
    }

    protected function cleanup(string $extractDir, string $zipPath): void
    {
        try {
            File::deleteDirectory($extractDir);
            if (File::exists($zipPath)) {
                File::delete($zipPath);
            }
        } catch (\Throwable $e) {
            Log::warning('Update cleanup error: '.$e->getMessage());
        }
    }

    // ─── Version Helpers ────────────────────────────────────────────

    public function getCurrentVersion(): string
    {
        return config('version.current');
    }

    public function getBuildDate(): string
    {
        return config('version.build');
    }

    public function getUpdateHistory(): Collection
    {
        return UpdateLog::with('appliedByUser')->latest()->get();
    }

    public function getReleaseHistory(): Collection
    {
        return UpdateRelease::with('createdByUser')->latest()->get();
    }

    public function storeReleasePackage(UploadedFile $releaseFile, array $data, ?int $userId = null): UpdateRelease
    {
        $channel = Str::slug((string) ($data['channel'] ?? config('version.channel'))) ?: 'stable';
        $safeProduct = Str::slug((string) $data['product']) ?: 'product';
        $safeVersion = str_replace(['/', '\\', ' '], '-', $data['version']);
        $storedPath = $releaseFile->storeAs(
            'updates/releases/'.$safeProduct.'/'.$channel,
            'release-'.$safeVersion.'-'.time().'.zip',
            'local'
        );

        $absolutePath = Storage::disk('local')->path($storedPath);
        $checksum = $this->signatureService->checksumForFile($absolutePath);
        $signature = $this->signatureService->signRelease($data['product'], $data['version'], $checksum);

        return UpdateRelease::updateOrCreate(
            [
                'product' => $data['product'],
                'channel' => $channel,
                'version' => $data['version'],
            ],
            [
                'type' => $data['type'],
                'description' => $data['description'] ?? null,
                'changelog' => $data['changelog'] ?? null,
                'min_php_version' => $data['min_php_version'],
                'file_disk' => 'local',
                'file_path' => $storedPath,
                'file_name' => $releaseFile->getClientOriginalName(),
                'file_size' => (int) $releaseFile->getSize(),
                'checksum' => $checksum,
                'signature' => $signature,
                'is_published' => (bool) ($data['is_published'] ?? false),
                'published_at' => ! empty($data['is_published']) ? now() : null,
                'created_by' => $userId,
            ]
        );
    }

    public function getPublicKeyFingerprint(): string
    {
        return $this->signatureService->getPublicKeyFingerprint();
    }

    public function getPublicKeyContents(): string
    {
        return $this->signatureService->getPublicKey();
    }

    public function getPublicKeyFingerprintOrNull(): ?string
    {
        return $this->signatureService->getPublicKeyFingerprintOrNull();
    }

    public function getPublicKeyContentsOrNull(): ?string
    {
        return $this->signatureService->getPublicKeyOrNull();
    }

    public function signingIsReady(): bool
    {
        return $this->signatureService->signingIsReady();
    }
}
