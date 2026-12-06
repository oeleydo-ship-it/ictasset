<?php

namespace Tests\Feature;

use App\Http\Controllers\InstallerController;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Workspace;
use App\Services\HostingEnvironmentService;
use Database\Seeders\RbacSeeder;
use Database\Seeders\SaasSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use ReflectionMethod;
use Tests\TestCase;

class InstallerControlPanelTest extends TestCase
{
    use LazilyRefreshDatabase;

    private ?string $originalInstalledContent = null;

    protected function setUp(): void
    {
        parent::setUp();
        $installedPath = storage_path('installed');
        if (File::exists($installedPath)) {
            $this->originalInstalledContent = File::get($installedPath);
        }
    }

    protected function tearDown(): void
    {
        $installedPath = storage_path('installed');
        if ($this->originalInstalledContent !== null) {
            File::put($installedPath, $this->originalInstalledContent);
        }

        parent::tearDown();
    }

    public function test_hosting_environment_service_detects_control_panels_web_servers_and_proxies(): void
    {
        $service = new HostingEnvironmentService;

        $this->assertSame('cpanel', $service->detectPanel(['DOCUMENT_ROOT' => '/home/acme/public_html'], '/home/acme/public_html')['key']);
        $this->assertSame('localhost', $service->detectPanel(['DOCUMENT_ROOT' => '/home/acme/public_html'], '/home/acme/public_html')['default_db_host']);
        $this->assertSame('plesk', $service->detectPanel(['DOCUMENT_ROOT' => '/var/www/vhosts/acme.com/httpdocs/public'], '/var/www/vhosts/acme.com/httpdocs')['key']);
        $this->assertSame('directadmin', $service->detectPanel(['DOCUMENT_ROOT' => '/home/da/domains/acme.com/public_html/public'], '/home/da/domains/acme.com/public_html')['key']);
        $this->assertSame('cloudpanel', $service->detectPanel(['DOCUMENT_ROOT' => '/home/clp/htdocs/app/public'], '/home/clp/htdocs/app')['key']);
        $this->assertSame('cyberpanel', $service->detectPanel(['SERVER_SOFTWARE' => 'LiteSpeed', 'DOCUMENT_ROOT' => '/home/site.com/public_html/public'], '/home/site.com/public_html')['key']);
        $this->assertSame('aapanel', $service->detectPanel(['DOCUMENT_ROOT' => '/www/wwwroot/app/public'], '/www/wwwroot/app')['key']);
        $this->assertSame('hestiacp', $service->detectPanel(['DOCUMENT_ROOT' => '/home/hcp/web/app.com/public_html/public'], '/home/hcp/web/app.com/public_html')['key']);

        $this->assertSame('LiteSpeed', $service->detectWebServer(['SERVER_SOFTWARE' => 'LiteSpeed']));
        $this->assertSame('OpenLiteSpeed', $service->detectWebServer(['SERVER_SOFTWARE' => 'OpenLiteSpeed']));
        $this->assertSame('Apache', $service->detectWebServer(['SERVER_SOFTWARE' => 'Apache/2.4.58 (Unix)']));
        $this->assertSame('Nginx', $service->detectWebServer(['SERVER_SOFTWARE' => 'nginx/1.24.0']));

        $this->assertTrue($service->isServingFromPublic(['SCRIPT_FILENAME' => '/home/acme/app/public/index.php', 'DOCUMENT_ROOT' => '/home/acme/app/public']));
        $this->assertFalse($service->isServingFromPublic(['SCRIPT_FILENAME' => '/home/acme/public_html/index.php', 'DOCUMENT_ROOT' => '/home/acme/public_html'], '/home/acme/public_html/public'));

        $proxiedReq = Request::create('/install', 'GET', [], [], [], [
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.10',
            'HTTP_HOST' => 'assets.example.com',
        ]);
        $this->assertTrue($service->isBehindProxy($proxiedReq));
        $this->assertTrue($service->isHttpsDetected($proxiedReq));
        $this->assertSame('https://assets.example.com', $service->detectAppUrl($proxiedReq));

        $cron = $service->cronCommand('/home/acme/ictasset', '/usr/local/bin/ea-php83');
        $this->assertStringContainsString('/home/acme/ictasset', $cron);
        $this->assertStringContainsString('/usr/local/bin/ea-php83', $cron);
        $this->assertStringContainsString('artisan schedule:run', $cron);
    }

    public function test_test_database_endpoint_is_blocked_after_installation(): void
    {
        $this->postJson(route('install.database.test'), [
            'db_connection' => 'sqlite',
            'db_database' => 'test.sqlite',
        ])->assertRedirect(route('home'));
    }

    public function test_preinstall_wizard_pages_and_database_connection_probe_work(): void
    {
        $installedPath = storage_path('installed');
        File::delete($installedPath);

        $sqliteTemp = database_path('installer_probe_test.sqlite');

        try {
            $this->get(route('install.index'))
                ->assertOk()
                ->assertSee('Detected Server Environment')
                ->assertSee('cPanel / WHM');

            $this->get(route('install.requirements'))
                ->assertOk()
                ->assertSee('Shared Hosting Diagnostics')
                ->assertSee('.env / root directory');

            $this->get(route('install.database'))
                ->assertOk()
                ->assertSee('Advanced Control Panel Options')
                ->assertSee('Test Connection');

            // Path traversal rejected on SQLite probe
            $this->postJson(route('install.database.test'), [
                'db_connection' => 'sqlite',
                'db_database' => '../evil.sqlite',
            ])->assertUnprocessable()->assertJsonPath('ok', false);

            // Valid SQLite probe succeeds and verifies table privileges
            $this->postJson(route('install.database.test'), [
                'db_connection' => 'sqlite',
                'db_database' => 'installer_probe_test.sqlite',
            ])->assertOk()
                ->assertJsonPath('ok', true)
                ->assertJsonPath('privileges_ok', true);

            $this->get(route('install.admin'))
                ->assertOk()
                ->assertSee('Deployment Mode');
        } finally {
            if (File::exists($sqliteTemp)) {
                File::delete($sqliteTemp);
            }
            if ($this->originalInstalledContent !== null) {
                File::put($installedPath, $this->originalInstalledContent);
            }
        }
    }

    public function test_build_env_content_includes_control_panel_settings_and_escapes_secrets(): void
    {
        $controller = app(InstallerController::class);
        $method = new ReflectionMethod($controller, 'buildEnvContent');
        $method->setAccessible(true);

        $request = Request::create('/install/database', 'POST', [
            'app_name' => 'Acme "IT" & Ops',
            'app_url' => 'https://assets.acme.com',
            'app_timezone' => 'Asia/Dubai',
            'force_https' => '1',
            'trust_proxies' => '1',
            'db_connection' => 'mariadb',
            'db_host' => 'localhost',
            'db_port' => '3306',
            'db_socket' => '/var/lib/mysql/mysql.sock',
            'db_prefix' => 'ict_',
            'db_database' => 'acme_assets',
            'db_username' => 'acme_dbuser',
            'db_password' => 'P@ss$word"123',
        ]);

        $env = $method->invoke($controller, $request, 'base64:testkey');

        $this->assertStringContainsString('APP_TIMEZONE=Asia/Dubai', $env);
        $this->assertStringContainsString('FORCE_HTTPS=true', $env);
        $this->assertStringContainsString('TRUSTED_PROXIES=*', $env);
        $this->assertStringContainsString('DB_CONNECTION=mariadb', $env);
        $this->assertStringContainsString('DB_SOCKET="/var/lib/mysql/mysql.sock"', $env);
        $this->assertStringContainsString('DB_PREFIX="ict_"', $env);
        $this->assertStringContainsString('DB_PASSWORD="P@ss\\$word\\"123"', $env);
        $this->assertStringContainsString('SESSION_DRIVER=file', $env);
        $this->assertStringContainsString('CACHE_STORE=file', $env);
        $this->assertStringContainsString('QUEUE_CONNECTION=sync', $env);
    }

    public function test_create_admin_supports_saas_deployment_mode_and_workspace_name(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(SaasSeeder::class);

        $installedPath = storage_path('installed');
        File::delete($installedPath);

        try {
            $this->post(route('install.admin.create'), [
                'name' => 'Platform Owner',
                'email' => 'owner@saas-test.com',
                'password' => 'StrongPass123!',
                'password_confirmation' => 'StrongPass123!',
                'deployment_mode' => 'saas',
                'workspace_name' => 'Acme Cloud HQ',
                'registration_enabled' => '1',
                'landing_enabled' => '1',
            ])->assertRedirect(route('install.complete'));

            $this->assertSame('saas', PlatformSetting::deploymentMode());
            $this->assertTrue(PlatformSetting::registrationEnabled());
            $this->assertTrue(PlatformSetting::landingEnabled());

            $workspace = Workspace::where('name', 'Acme Cloud HQ')->firstOrFail();
            $this->assertNotNull($workspace->currentSubscription());
            $this->assertSame(Plan::where('slug', 'enterprise')->value('id'), $workspace->currentSubscription()->plan_id);
        } finally {
            if ($this->originalInstalledContent !== null) {
                File::put($installedPath, $this->originalInstalledContent);
            }
        }
    }

    public function test_htaccess_rules_protect_dotfiles_and_allow_well_known(): void
    {
        $rootHtaccess = File::get(base_path('.htaccess'));
        $publicHtaccess = File::get(public_path('.htaccess'));
        $rootIndex = File::get(base_path('index.php'));

        $this->assertStringContainsString('RewriteCond %{REQUEST_URI} ^/\.well-known/', $rootHtaccess);
        $this->assertStringContainsString('RewriteRule ^\. - [F,L]', $rootHtaccess);
        $this->assertStringContainsString('RewriteRule ^(.*)$ public/$1 [L]', $rootHtaccess);
        $this->assertStringContainsString('Options -MultiViews -Indexes', $rootHtaccess);

        $this->assertStringContainsString('RewriteCond %{REQUEST_URI} !^/\.well-known/', $publicHtaccess);
        $this->assertStringContainsString('RewriteRule (?:^|/)\. - [F,L]', $publicHtaccess);

        $this->assertStringContainsString("require __DIR__.'/public/index.php';", $rootIndex);
    }
}
