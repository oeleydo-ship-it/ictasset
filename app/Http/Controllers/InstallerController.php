<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Models\Role;

class InstallerController extends Controller
{
    // ─── Step 1: Welcome ────────────────────────────────────────────

    public function index()
    {
        if ($this->isInstalled()) {
            return redirect('/');
        }

        return view('installer.welcome');
    }

    // ─── Step 2: Requirements ───────────────────────────────────────

    public function requirements()
    {
        if ($this->isInstalled()) {
            return redirect('/');
        }

        $requirements = $this->checkRequirements();
        $allPassed    = collect($requirements)->every(fn($r) => $r['passed']);
        $permissions  = $this->checkPermissions();
        $permsPassed  = collect($permissions)->every(fn($p) => $p['passed']);

        return view('installer.requirements', compact('requirements', 'allPassed', 'permissions', 'permsPassed'));
    }

    // ─── Step 3: Database Configuration ─────────────────────────────

    public function database()
    {
        if ($this->isInstalled()) {
            return redirect('/');
        }

        $envExists = File::exists(base_path('.env'));

        return view('installer.database', compact('envExists'));
    }

    public function saveDatabase(Request $request)
    {
        $request->validate([
            'db_connection' => 'required|in:mysql,pgsql,sqlite',
            'db_host'       => 'required_unless:db_connection,sqlite|nullable|string|max:255',
            'db_port'       => 'required_unless:db_connection,sqlite|nullable|integer',
            'db_database'   => 'required|string|max:255',
            'db_username'   => 'required_unless:db_connection,sqlite|nullable|string|max:255',
            'db_password'   => 'nullable|string|max:255',
            'app_name'      => 'required|string|max:255',
            'app_url'       => 'required|url',
        ]);

        // Test DB connection first
        $testResult = $this->testDatabaseConnection($request);
        if ($testResult !== true) {
            return back()->withInput()->with('error', 'Database connection failed: ' . $testResult);
        }

        // Write .env file
        $this->writeEnvFile($request);

        // Clear config cache so new .env is picked up
        try { Artisan::call('config:clear'); } catch (\Throwable $e) {}

        return redirect()->route('install.migration');
    }

    // ─── Step 4: Migration ──────────────────────────────────────────

    public function migration()
    {
        if ($this->isInstalled()) {
            return redirect('/');
        }

        return view('installer.migration');
    }

    public function runMigration(Request $request)
    {
        try {
            try { Artisan::call('optimize:clear'); } catch (\Throwable $e) {}

            // Generate app key if not set
            $envContent = File::get(base_path('.env'));
            if (str_contains($envContent, 'APP_KEY=') && !str_contains($envContent, 'APP_KEY=base64:')) {
                Artisan::call('key:generate', ['--force' => true]);
            }

            // Run migrations
            Artisan::call('migrate', ['--force' => true]);

            // Always seed roles and permissions
            Artisan::call('db:seed', [
                '--class' => 'Database\\Seeders\\RbacSeeder',
                '--force' => true,
            ]);

            // Optionally seed demo data
            if ($request->boolean('seed_demo')) {
                Artisan::call('db:seed', [
                    '--class' => 'Database\\Seeders\\DatabaseSeeder',
                    '--force' => true,
                ]);
            }

            // Create storage link (--force recreates even if symlink already exists)
            try { Artisan::call('storage:link', ['--force' => true]); } catch (\Throwable $e) {}

            return redirect()->route('install.admin');
        } catch (\Throwable $e) {
            Log::error('Installer migration step failed: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return back()->with('error', 'Migration failed: ' . $e->getMessage());
        }
    }

    // ─── Step 5: Admin Account ──────────────────────────────────────

    public function admin()
    {
        if ($this->isInstalled()) {
            return redirect('/');
        }

        return view('installer.admin');
    }

    public function createAdmin(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255',
            'password' => 'required|string|min:8|confirmed',
        ]);

        try {
            $user = User::create([
                'name'     => $request->name,
                'email'    => $request->email,
                'password' => $request->password,
                'role'     => 'admin',
                'status'   => 'active',
                'is_active' => true,
                'is_platform_admin' => true,
            ]);

            $workspace = \App\Models\Workspace::query()->first();
            if (! $workspace) {
                $workspace = \App\Models\Workspace::create([
                    'name' => 'Default Workspace',
                    'slug' => 'default',
                    'email' => $user->email,
                    'owner_id' => $user->id,
                    'status' => 'active',
                ]);
            } else {
                $workspace->update(['owner_id' => $user->id]);
            }

            $user->workspaces()->syncWithoutDetaching([$workspace->id => ['role' => 'owner']]);
            $user->update(['current_workspace_id' => $workspace->id]);

            \App\Models\PlatformSetting::set('deployment_mode', 'single');
            \App\Models\PlatformSetting::set('registration_enabled', '0');
            \App\Models\PlatformSetting::set('landing_enabled', '0');

            $superAdminRole = Role::where('slug', 'super-admin')->first();
            if ($superAdminRole) {
                $user->roles()->syncWithoutDetaching([$superAdminRole->id]);
            }

            return redirect()->route('install.complete');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Failed to create admin: ' . $e->getMessage());
        }
    }

    // ─── Step 6: Complete ───────────────────────────────────────────

    public function complete()
    {
        // Mark as installed
        File::put(storage_path('installed'), json_encode([
            'installed_at' => now()->toIso8601String(),
            'version'      => config('version.current', '1.0.0'),
            'php_version'  => PHP_VERSION,
        ]));

        // Clear all caches
        $commands = ['config:clear', 'route:clear', 'view:clear', 'cache:clear'];
        foreach ($commands as $cmd) {
            try { Artisan::call($cmd); } catch (\Throwable $e) {}
        }

        return view('installer.complete');
    }

    // ─── Helpers ────────────────────────────────────────────────────

    protected function isInstalled(): bool
    {
        return File::exists(storage_path('installed'));
    }

    protected function checkRequirements(): array
    {
        return [
            ['name' => 'PHP Version >= 8.2',       'passed' => version_compare(PHP_VERSION, '8.2.0', '>='), 'current' => PHP_VERSION],
            ['name' => 'BCMath Extension',          'passed' => extension_loaded('bcmath'),  'current' => extension_loaded('bcmath') ? 'Installed' : 'Missing'],
            ['name' => 'Ctype Extension',           'passed' => extension_loaded('ctype'),   'current' => extension_loaded('ctype') ? 'Installed' : 'Missing'],
            ['name' => 'JSON Extension',            'passed' => extension_loaded('json'),    'current' => extension_loaded('json') ? 'Installed' : 'Missing'],
            ['name' => 'Mbstring Extension',        'passed' => extension_loaded('mbstring'),'current' => extension_loaded('mbstring') ? 'Installed' : 'Missing'],
            ['name' => 'OpenSSL Extension',         'passed' => extension_loaded('openssl'), 'current' => extension_loaded('openssl') ? 'Installed' : 'Missing'],
            ['name' => 'PDO Extension',             'passed' => extension_loaded('pdo'),     'current' => extension_loaded('pdo') ? 'Installed' : 'Missing'],
            ['name' => 'PDO MySQL Extension',       'passed' => extension_loaded('pdo_mysql'),'current' => extension_loaded('pdo_mysql') ? 'Installed' : 'Missing'],
            ['name' => 'Tokenizer Extension',       'passed' => extension_loaded('tokenizer'),'current' => extension_loaded('tokenizer') ? 'Installed' : 'Missing'],
            ['name' => 'XML Extension',             'passed' => extension_loaded('xml'),     'current' => extension_loaded('xml') ? 'Installed' : 'Missing'],
            ['name' => 'Fileinfo Extension',        'passed' => extension_loaded('fileinfo'),'current' => extension_loaded('fileinfo') ? 'Installed' : 'Missing'],
            ['name' => 'Zip Extension',             'passed' => extension_loaded('zip'),     'current' => extension_loaded('zip') ? 'Installed' : 'Missing'],
            ['name' => 'cURL Extension',            'passed' => extension_loaded('curl'),    'current' => extension_loaded('curl') ? 'Installed' : 'Missing'],
            ['name' => 'GD Extension',              'passed' => extension_loaded('gd'),      'current' => extension_loaded('gd') ? 'Installed' : 'Missing'],
        ];
    }

    protected function checkPermissions(): array
    {
        $dirs = [
            'storage/app'       => storage_path('app'),
            'storage/framework' => storage_path('framework'),
            'storage/logs'      => storage_path('logs'),
            'bootstrap/cache'   => base_path('bootstrap/cache'),
            'public'            => public_path(),
        ];

        $permissions = [];
        foreach ($dirs as $label => $path) {
            $permissions[] = [
                'name'   => $label,
                'passed' => is_writable($path),
                'current' => is_writable($path) ? 'Writable' : 'Not Writable',
            ];
        }

        return $permissions;
    }

    protected function testDatabaseConnection(Request $request)
    {
        try {
            $connection = $request->db_connection;

            if ($connection === 'sqlite') {
                $dbPath = $request->db_database;
                if (!str_starts_with($dbPath, '/') && !str_contains($dbPath, ':')) {
                    $dbPath = database_path($dbPath);
                }
                if (!File::exists($dbPath)) {
                    File::ensureDirectoryExists(dirname($dbPath));
                    touch($dbPath);
                }
                return true;
            }

            $config = [
                'driver'   => $connection,
                'host'     => $request->db_host,
                'port'     => $request->db_port,
                'database' => $request->db_database,
                'username' => $request->db_username,
                'password' => $request->db_password ?? '',
                'charset'  => 'utf8mb4',
                'collation'=> 'utf8mb4_unicode_ci',
            ];

            config(['database.connections.install_test' => $config]);
            DB::connection('install_test')->getPdo();

            return true;
        } catch (\Throwable $e) {
            return $e->getMessage();
        }
    }

    protected function writeEnvFile(Request $request): void
    {
        $appKey = 'base64:' . base64_encode(random_bytes(32));

        $envContent = $this->buildEnvContent($request, $appKey);

        File::put(base_path('.env'), $envContent);
    }

    protected function buildEnvContent(Request $request, string $appKey): string
    {
        $connection = $request->db_connection;
        $dbHost     = $request->db_host ?? '127.0.0.1';
        $dbPort     = $request->db_port ?? ($connection === 'pgsql' ? '5432' : '3306');
        $dbDatabase = $request->db_database;
        $dbUsername = $request->db_username ?? '';
        $dbPassword = $request->db_password ?? '';

        $appName = str_replace('"', '\\"', $request->app_name);

        $env = <<<ENV
APP_NAME="{$appName}"
APP_ENV=production
APP_KEY={$appKey}
APP_DEBUG=false
APP_URL={$request->app_url}
APP_VERSION=1.0.0
APP_BUILD={$this->getBuildDate()}

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

APP_MAINTENANCE_DRIVER=file

BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=error

DB_CONNECTION={$connection}
ENV;

        if ($connection !== 'sqlite') {
            $env .= <<<ENV

DB_HOST={$dbHost}
DB_PORT={$dbPort}
DB_DATABASE={$dbDatabase}
DB_USERNAME={$dbUsername}
DB_PASSWORD={$dbPassword}
ENV;
        } else {
            $env .= "\nDB_DATABASE={$dbDatabase}";
        }

        $env .= <<<ENV


SESSION_DRIVER=file
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync

CACHE_STORE=file

MAIL_MAILER=log
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS="noreply@{$this->getDomain($request->app_url)}"
MAIL_FROM_NAME="{$appName}"
ENV;

        return $env;
    }

    protected function getBuildDate(): string
    {
        return date('Ymd');
    }

    protected function getDomain(string $url): string
    {
        return parse_url($url, PHP_URL_HOST) ?? 'localhost';
    }
}
