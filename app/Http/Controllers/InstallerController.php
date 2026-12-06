<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Services\HostingEnvironmentService;
use App\Services\InstallationStatusService;
use DateTimeZone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class InstallerController extends Controller
{
    public function __construct(
        protected HostingEnvironmentService $envService,
        protected InstallationStatusService $installationStatus,
    ) {}

    // ─── Step 1: Welcome ────────────────────────────────────────────

    public function index(Request $request)
    {
        if ($this->isInstalled()) {
            return redirect('/');
        }

        $envSummary = $this->envService->summary($request);

        return view('installer.welcome', compact('envSummary'));
    }

    // ─── Step 2: Requirements ───────────────────────────────────────

    public function requirements(Request $request)
    {
        if ($this->isInstalled()) {
            return redirect('/');
        }

        foreach ([
            storage_path('app/public'),
            storage_path('framework/cache/data'),
            storage_path('framework/sessions'),
            storage_path('framework/views'),
            storage_path('logs'),
        ] as $dir) {
            File::ensureDirectoryExists($dir);
        }

        $requirements = $this->checkRequirements();
        $allPassed = collect($requirements)->every(fn ($r) => $r['passed']);
        $permissions = $this->checkPermissions();
        $permsPassed = collect($permissions)->every(fn ($p) => $p['passed']);
        $diagnostics = $this->envService->phpDiagnostics();
        $envSummary = $this->envService->summary($request);

        return view('installer.requirements', compact('requirements', 'allPassed', 'permissions', 'permsPassed', 'diagnostics', 'envSummary'));
    }

    // ─── Step 3: Database Configuration ─────────────────────────────

    public function database(Request $request)
    {
        if ($this->isInstalled()) {
            return redirect('/');
        }

        $envExists = File::exists(base_path('.env'));
        $envSummary = $this->envService->summary($request);
        $timezones = DateTimeZone::listIdentifiers();
        $detectedUrl = $envSummary['detected_url'];
        $defaultDbHost = $envSummary['panel']['default_db_host'];

        return view('installer.database', compact('envExists', 'envSummary', 'timezones', 'detectedUrl', 'defaultDbHost'));
    }

    public function testDatabase(Request $request): JsonResponse
    {
        $request->validate($this->databaseValidationRules(partialTest: true));

        $result = $this->testDatabaseConnection($request);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function saveDatabase(Request $request)
    {
        $request->validate($this->databaseValidationRules());

        $testResult = $this->testDatabaseConnection($request);
        if (! $testResult['ok']) {
            return back()->withInput()->with('error', 'Database connection failed: '.$testResult['message']);
        }

        if (! $testResult['privileges_ok']) {
            return back()->withInput()->with('error', 'Database user connected but lacks CREATE/DROP table permissions: '.$testResult['message']);
        }

        $this->installationStatus->markWizardInProgress();
        $this->writeEnvFile($request);

        try {
            Artisan::call('config:clear');
        } catch (\Throwable $e) {
        }

        return redirect()->route('install.migration');
    }

    // ─── Step 4: Migration ──────────────────────────────────────────

    public function migration(Request $request)
    {
        if ($this->isInstalled()) {
            return redirect('/');
        }

        $envSummary = $this->envService->summary($request);

        return view('installer.migration', compact('envSummary'));
    }

    public function runMigration(Request $request)
    {
        @set_time_limit(300);
        @ini_set('memory_limit', '256M');

        $this->installationStatus->markWizardInProgress();

        try {
            try {
                Artisan::call('optimize:clear');
            } catch (\Throwable $e) {
            }

            $envContent = File::exists(base_path('.env')) ? File::get(base_path('.env')) : '';
            if ($envContent !== '' && str_contains($envContent, 'APP_KEY=') && ! str_contains($envContent, 'APP_KEY=base64:')) {
                Artisan::call('key:generate', ['--force' => true]);
            }

            Artisan::call('migrate', ['--force' => true]);

            Artisan::call('db:seed', [
                '--class' => 'Database\\Seeders\\RbacSeeder',
                '--force' => true,
            ]);

            Artisan::call('db:seed', [
                '--class' => 'Database\\Seeders\\SaasSeeder',
                '--force' => true,
            ]);

            if ($request->boolean('seed_demo')) {
                Artisan::call('db:seed', [
                    '--class' => 'Database\\Seeders\\DatabaseSeeder',
                    '--force' => true,
                ]);
            }

            if (! $this->envService->isFunctionDisabled('symlink')) {
                try {
                    Artisan::call('storage:link', ['--force' => true]);
                } catch (\Throwable $e) {
                }
            }

            return redirect()->route('install.admin');
        } catch (\Throwable $e) {
            Log::error('Installer migration step failed: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return back()->with('error', 'Migration failed: '.$e->getMessage());
        }
    }

    // ─── Step 5: Admin Account ──────────────────────────────────────

    public function admin(Request $request)
    {
        if ($this->isInstalled()) {
            return redirect('/');
        }

        $envSummary = $this->envService->summary($request);

        return view('installer.admin', compact('envSummary'));
    }

    public function createAdmin(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'deployment_mode' => 'nullable|in:single,saas',
            'workspace_name' => 'nullable|string|max:255',
            'registration_enabled' => 'nullable|boolean',
            'landing_enabled' => 'nullable|boolean',
        ]);

        try {
            $this->installationStatus->markWizardInProgress();

            $deploymentMode = $request->input('deployment_mode', 'single') ?: 'single';
            $workspaceName = trim((string) $request->input('workspace_name', '')) ?: 'Default Workspace';

            $user = new User([
                'name' => $request->name,
                'email' => $request->email,
                'password' => $request->password,
                'role' => 'admin',
                'status' => 'active',
                'is_active' => true,
            ]);
            $user->forceFill(['is_platform_admin' => true])->save();

            $workspace = Workspace::query()->first();
            if (! $workspace) {
                $workspace = Workspace::create([
                    'name' => $workspaceName,
                    'company_name' => $workspaceName,
                    'slug' => Str::slug($workspaceName) === 'default-workspace' ? 'default' : Str::slug($workspaceName).'-'.Str::lower(Str::random(4)),
                    'email' => $user->email,
                    'owner_id' => $user->id,
                    'status' => 'active',
                ]);
            } else {
                $workspace->update([
                    'owner_id' => $user->id,
                    'name' => $workspaceName,
                    'company_name' => $workspaceName,
                ]);
            }

            $user->workspaces()->syncWithoutDetaching([$workspace->id => ['role' => 'owner']]);
            $user->update(['current_workspace_id' => $workspace->id]);

            PlatformSetting::set('deployment_mode', $deploymentMode);
            if ($deploymentMode === 'saas') {
                PlatformSetting::set('registration_enabled', $request->boolean('registration_enabled') ? '1' : '0');
                PlatformSetting::set('landing_enabled', $request->boolean('landing_enabled') ? '1' : '0');

                if (! $workspace->currentSubscription()) {
                    $defaultPlan = Plan::where('slug', 'enterprise')->first() ?? Plan::where('is_active', true)->orderByDesc('price_monthly')->first();
                    if ($defaultPlan) {
                        Subscription::create([
                            'workspace_id' => $workspace->id,
                            'plan_id' => $defaultPlan->id,
                            'status' => 'active',
                            'billing_cycle' => 'yearly',
                            'starts_at' => now(),
                            'ends_at' => now()->addYear(),
                            'gateway' => 'manual',
                        ]);
                    }
                }
            } else {
                PlatformSetting::set('registration_enabled', '0');
                PlatformSetting::set('landing_enabled', '0');
            }

            PlatformSetting::set('platform_name', config('app.name', 'ICT Asset'));
            PlatformSetting::set('platform_email', $user->email);

            $superAdminRole = Role::where('slug', 'super-admin')->first();
            if ($superAdminRole) {
                $user->roles()->syncWithoutDetaching([$superAdminRole->id]);
            }

            return redirect()->route('install.complete');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Failed to create admin: '.$e->getMessage());
        }
    }

    // ─── Step 6: Complete ───────────────────────────────────────────

    public function complete(Request $request)
    {
        if (! User::query()->where('is_platform_admin', true)->exists()) {
            return redirect()->route('install.admin')->with('error', 'Please create an administrator account first.');
        }

        $envSummary = $this->envService->summary($request);
        $deploymentMode = PlatformSetting::deploymentMode();

        $installKeyPath = storage_path('framework/install.key');
        if (File::exists($installKeyPath)) {
            File::delete($installKeyPath);
        }

        $this->installationStatus->clearWizardInProgress();

        if (! app()->runningUnitTests()) {
            $this->markEnvInstalled();
        }

        File::put(storage_path('installed'), json_encode([
            'installed_at' => now()->toIso8601String(),
            'version' => config('version.current', '1.0.0'),
            'php_version' => PHP_VERSION,
            'panel' => $envSummary['panel']['key'] ?? 'vps',
            'deployment_mode' => $deploymentMode,
        ]));

        $commands = ['config:clear', 'route:clear', 'view:clear', 'cache:clear'];
        foreach ($commands as $cmd) {
            try {
                Artisan::call($cmd);
            } catch (\Throwable $e) {
            }
        }

        $cronCommand = $this->envService->cronCommand();
        $mediaStatus = $this->envService->mediaDeliveryStatus();
        $panelGuides = $this->envService->panelGuides();

        return view('installer.complete', compact('envSummary', 'cronCommand', 'mediaStatus', 'panelGuides', 'deploymentMode'));
    }

    // ─── Helpers ────────────────────────────────────────────────────

    protected function isInstalled(): bool
    {
        return $this->installationStatus->isInstalled();
    }

    protected function markEnvInstalled(): void
    {
        $envPath = base_path('.env');
        if (! File::exists($envPath) || ! is_writable($envPath)) {
            return;
        }

        $content = File::get($envPath);

        if (preg_match('/^APP_INSTALLED=.*$/m', $content) === 1) {
            $content = (string) preg_replace('/^APP_INSTALLED=.*$/m', 'APP_INSTALLED=true', $content);
        } else {
            $content = rtrim($content)."\nAPP_INSTALLED=true\n";
        }

        if (preg_match('/^INSTALLER_ENABLED=.*$/m', $content) === 1) {
            $content = (string) preg_replace('/^INSTALLER_ENABLED=.*$/m', 'INSTALLER_ENABLED=false', $content);
        }

        File::put($envPath, $content);
    }

    /**
     * @return array<string, mixed>
     */
    protected function databaseValidationRules(bool $partialTest = false): array
    {
        $rules = [
            'db_connection' => 'required|in:mysql,mariadb,pgsql,sqlite',
            'db_host' => 'required_unless:db_connection,sqlite|nullable|string|max:255',
            'db_port' => 'required_unless:db_connection,sqlite|nullable|integer|min:1|max:65535',
            'db_socket' => 'nullable|string|max:255',
            'db_prefix' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9_]*$/'],
            'db_database' => 'required|string|max:255',
            'db_username' => 'required_unless:db_connection,sqlite|nullable|string|max:255',
            'db_password' => 'nullable|string|max:255',
        ];

        if (! $partialTest) {
            $rules['app_name'] = 'required|string|max:255';
            $rules['app_url'] = 'required|url';
            $rules['app_timezone'] = ['nullable', 'string', Rule::in(DateTimeZone::listIdentifiers())];
            $rules['force_https'] = 'nullable|boolean';
            $rules['trust_proxies'] = 'nullable|boolean';
        }

        return $rules;
    }

    /**
     * @return array<int, array{name: string, passed: bool, current: string}>
     */
    protected function checkRequirements(): array
    {
        $hasDbDriver = extension_loaded('pdo_mysql') || extension_loaded('pdo_pgsql') || extension_loaded('pdo_sqlite');
        $loadedDrivers = array_values(array_filter([
            extension_loaded('pdo_mysql') ? 'MySQL' : null,
            extension_loaded('pdo_pgsql') ? 'PgSQL' : null,
            extension_loaded('pdo_sqlite') ? 'SQLite' : null,
        ]));

        return [
            ['name' => 'PHP Version >= 8.2',        'passed' => version_compare(PHP_VERSION, '8.2.0', '>='), 'current' => PHP_VERSION],
            ['name' => 'BCMath Extension',           'passed' => extension_loaded('bcmath'),    'current' => extension_loaded('bcmath') ? 'Installed' : 'Missing'],
            ['name' => 'Ctype Extension',            'passed' => extension_loaded('ctype'),     'current' => extension_loaded('ctype') ? 'Installed' : 'Missing'],
            ['name' => 'JSON Extension',             'passed' => extension_loaded('json'),      'current' => extension_loaded('json') ? 'Installed' : 'Missing'],
            ['name' => 'Mbstring Extension',         'passed' => extension_loaded('mbstring'),  'current' => extension_loaded('mbstring') ? 'Installed' : 'Missing'],
            ['name' => 'OpenSSL Extension',          'passed' => extension_loaded('openssl'),   'current' => extension_loaded('openssl') ? 'Installed' : 'Missing'],
            ['name' => 'PDO Extension',              'passed' => extension_loaded('pdo'),       'current' => extension_loaded('pdo') ? 'Installed' : 'Missing'],
            ['name' => 'PDO Database Driver',        'passed' => $hasDbDriver,                  'current' => $hasDbDriver ? implode(', ', $loadedDrivers) : 'Missing'],
            ['name' => 'Tokenizer Extension',        'passed' => extension_loaded('tokenizer'), 'current' => extension_loaded('tokenizer') ? 'Installed' : 'Missing'],
            ['name' => 'XML Extension',              'passed' => extension_loaded('xml'),       'current' => extension_loaded('xml') ? 'Installed' : 'Missing'],
            ['name' => 'Fileinfo Extension',         'passed' => extension_loaded('fileinfo'),  'current' => extension_loaded('fileinfo') ? 'Installed' : 'Missing'],
            ['name' => 'Zip Extension',              'passed' => extension_loaded('zip'),       'current' => extension_loaded('zip') ? 'Installed' : 'Missing'],
            ['name' => 'cURL Extension',             'passed' => extension_loaded('curl'),      'current' => extension_loaded('curl') ? 'Installed' : 'Missing'],
            ['name' => 'GD Extension',               'passed' => extension_loaded('gd'),        'current' => extension_loaded('gd') ? 'Installed' : 'Missing'],
        ];
    }

    /**
     * @return array<int, array{name: string, passed: bool, current: string}>
     */
    protected function checkPermissions(): array
    {
        $envFile = base_path('.env');
        $envWritable = File::exists($envFile) ? is_writable($envFile) : is_writable(base_path());

        $dirs = [
            '.env / root directory' => $envWritable,
            'storage/app' => is_writable(storage_path('app')),
            'storage/framework' => is_writable(storage_path('framework')),
            'storage/logs' => is_writable(storage_path('logs')),
            'bootstrap/cache' => is_writable(base_path('bootstrap/cache')),
            'public' => is_writable(public_path()),
        ];

        $permissions = [];
        foreach ($dirs as $label => $writable) {
            $permissions[] = [
                'name' => $label,
                'passed' => $writable,
                'current' => $writable ? 'Writable' : 'Not Writable',
            ];
        }

        return $permissions;
    }

    /**
     * @return array{ok: bool, message: string, version: ?string, existing_tables: int, privileges_ok: bool}
     */
    protected function testDatabaseConnection(Request $request): array
    {
        try {
            $connection = (string) $request->db_connection;

            if ($connection === 'sqlite') {
                $dbName = ltrim(str_replace('\\', '/', trim((string) $request->db_database)), '/');
                if ($dbName === '' || str_contains($dbName, '..') || str_contains($dbName, ':') || str_contains($dbName, "\0")) {
                    return [
                        'ok' => false,
                        'message' => 'Invalid SQLite database filename.',
                        'version' => null,
                        'existing_tables' => 0,
                        'privileges_ok' => false,
                    ];
                }
                $dbPath = database_path($dbName);
                if (! File::exists($dbPath)) {
                    File::ensureDirectoryExists(dirname($dbPath));
                    touch($dbPath);
                }

                config([
                    'database.connections.install_test' => [
                        'driver' => 'sqlite',
                        'database' => $dbPath,
                        'prefix' => (string) ($request->db_prefix ?? ''),
                    ],
                ]);
                DB::purge('install_test');
                $conn = DB::connection('install_test');
                $pdo = $conn->getPdo();
                $version = (string) ($pdo->query('select sqlite_version()')->fetchColumn() ?: 'SQLite');
                $tables = count($conn->select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'"));
                $conn->statement('CREATE TABLE IF NOT EXISTS __ictasset_install_probe (id INTEGER PRIMARY KEY)');
                $conn->statement('DROP TABLE IF EXISTS __ictasset_install_probe');

                return [
                    'ok' => true,
                    'message' => 'Connected to SQLite successfully.',
                    'version' => 'SQLite '.$version,
                    'existing_tables' => $tables,
                    'privileges_ok' => true,
                ];
            }

            $driver = $connection === 'mariadb' ? 'mariadb' : $connection;
            $config = [
                'driver' => $driver,
                'host' => $request->db_host,
                'port' => $request->db_port,
                'database' => $request->db_database,
                'username' => $request->db_username,
                'password' => $request->db_password ?? '',
                'prefix' => (string) ($request->db_prefix ?? ''),
            ];

            if ($connection !== 'pgsql') {
                $config['charset'] = 'utf8mb4';
                $config['collation'] = 'utf8mb4_unicode_ci';
                if ($request->filled('db_socket')) {
                    $config['unix_socket'] = (string) $request->db_socket;
                }
            } else {
                $config['charset'] = 'utf8';
                $config['search_path'] = 'public';
            }

            config(['database.connections.install_test' => $config]);
            DB::purge('install_test');
            $conn = DB::connection('install_test');
            $pdo = $conn->getPdo();

            $version = (string) ($pdo->query('SELECT VERSION()')->fetchColumn() ?: strtoupper($connection));
            if ($connection === 'pgsql') {
                $tables = count($conn->select("SELECT tablename FROM pg_tables WHERE schemaname = 'public'"));
                $conn->statement('CREATE TABLE IF NOT EXISTS __ictasset_install_probe (id INT PRIMARY KEY)');
                $conn->statement('DROP TABLE IF EXISTS __ictasset_install_probe');
            } else {
                $tables = count($conn->select('SHOW TABLES'));
                $conn->statement('CREATE TABLE IF NOT EXISTS `__ictasset_install_probe` (`id` INT NOT NULL PRIMARY KEY)');
                $conn->statement('DROP TABLE IF EXISTS `__ictasset_install_probe`');
            }

            return [
                'ok' => true,
                'message' => 'Database connection & table privileges verified.',
                'version' => $version,
                'existing_tables' => $tables,
                'privileges_ok' => true,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => $e->getMessage(),
                'version' => null,
                'existing_tables' => 0,
                'privileges_ok' => false,
            ];
        }
    }

    protected function writeEnvFile(Request $request): void
    {
        $appKey = 'base64:'.base64_encode(random_bytes(32));
        $envContent = $this->buildEnvContent($request, $appKey);
        File::put(base_path('.env'), $envContent);
    }

    protected function buildEnvContent(Request $request, string $appKey): string
    {
        $connection = (string) $request->db_connection;
        $dbHost = $this->escapeEnvValue((string) ($request->db_host ?? '127.0.0.1'));
        $dbPort = $this->escapeEnvValue((string) ($request->db_port ?? ($connection === 'pgsql' ? '5432' : '3306')));
        $dbSocket = $this->escapeEnvValue((string) ($request->db_socket ?? ''));
        $dbPrefix = $this->escapeEnvValue((string) ($request->db_prefix ?? ''));
        $dbDatabase = $this->escapeEnvValue((string) $request->db_database);
        $dbUsername = $this->escapeEnvValue((string) ($request->db_username ?? ''));
        $dbPassword = $this->escapeEnvValue((string) ($request->db_password ?? ''));
        $appUrl = $this->stripNewlines((string) $request->app_url);
        $appName = $this->escapeEnvValue((string) $request->app_name);
        $appTimezone = $this->stripNewlines((string) ($request->input('app_timezone') ?: 'UTC'));
        $forceHttps = $request->boolean('force_https') ? 'true' : 'false';
        $trustedProxies = $request->boolean('trust_proxies') ? '*' : '';

        $env = <<<ENV
APP_NAME={$appName}
APP_ENV=production
APP_KEY={$appKey}
APP_DEBUG=false
APP_URL={$appUrl}
APP_TIMEZONE={$appTimezone}
FORCE_HTTPS={$forceHttps}
TRUSTED_PROXIES={$trustedProxies}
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
DB_PREFIX={$dbPrefix}
ENV;

        if ($connection !== 'sqlite') {
            $env .= <<<ENV

DB_HOST={$dbHost}
DB_PORT={$dbPort}
DB_SOCKET={$dbSocket}
DB_DATABASE={$dbDatabase}
DB_USERNAME={$dbUsername}
DB_PASSWORD={$dbPassword}
ENV;
        } else {
            $sqliteDatabase = $this->escapeEnvValue(database_path(ltrim(str_replace('\\', '/', trim((string) $request->db_database)), '/')));
            $env .= "\nDB_DATABASE={$sqliteDatabase}";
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
MAIL_FROM_ADDRESS="noreply@{$this->getDomain($appUrl)}"
MAIL_FROM_NAME={$appName}
ENV;

        return $env;
    }

    protected function stripNewlines(string $value): string
    {
        return str_replace(["\r", "\n", "\0"], '', $value);
    }

    protected function escapeEnvValue(string $value): string
    {
        $clean = $this->stripNewlines($value);
        $escaped = str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $clean);

        return '"'.$escaped.'"';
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
