<?php

namespace App\Services;

use Illuminate\Http\Request;

class HostingEnvironmentService
{
    /**
     * Detect the hosting control panel from server variables and filesystem paths.
     *
     * @param  array<string, mixed>|null  $server
     * @return array{
     *     key: string,
     *     name: string,
     *     default_db_host: string,
     *     db_hint: string,
     *     docroot_hint: string,
     *     cron_hint: string
     * }
     */
    public function detectPanel(?array $server = null, ?string $basePath = null): array
    {
        $env = $server ?? $_SERVER;
        $rawPath = str_replace('\\', '/', $basePath ?? base_path());
        $docRoot = str_replace('\\', '/', (string) ($env['DOCUMENT_ROOT'] ?? ''));
        $serverSoftware = strtolower((string) ($env['SERVER_SOFTWARE'] ?? ''));
        $probeHostMarkers = $server === null && $basePath === null;

        $candidates = $rawPath.'|'.$docRoot;

        if (str_contains($candidates, '/www/wwwroot') || ($probeHostMarkers && is_dir('/www/server/panel'))) {
            return $this->panelMeta('aapanel');
        }

        if (preg_match('#/home/[^/]+/web/[^/]+/public_html#i', $candidates) || ($probeHostMarkers && is_dir('/usr/local/hestia'))) {
            return $this->panelMeta('hestiacp');
        }

        if (preg_match('#/domains/[^/]+/public_html#i', $candidates) || ($probeHostMarkers && is_dir('/usr/local/directadmin'))) {
            return $this->panelMeta('directadmin');
        }

        if (preg_match('#/(vhosts|httpdocs)(/|$)#i', $candidates) || ($probeHostMarkers && is_dir('/usr/local/psa'))) {
            return $this->panelMeta('plesk');
        }

        if (preg_match('#/home/[^/]+/htdocs(/|$)#i', $candidates)) {
            return $this->panelMeta('cloudpanel');
        }

        if (($probeHostMarkers && is_dir('/usr/local/CyberCP')) || (str_contains($serverSoftware, 'litespeed') && str_contains($candidates, '/public_html') && ! ($probeHostMarkers && is_dir('/usr/local/cpanel')))) {
            return $this->panelMeta('cyberpanel');
        }

        if (str_contains($candidates, '/public_html') || str_contains($candidates, '/cpanel') || ($probeHostMarkers && is_dir('/usr/local/cpanel'))) {
            return $this->panelMeta('cpanel');
        }

        return $this->panelMeta('vps');
    }

    public function detectWebServer(?array $server = null): string
    {
        $env = $server ?? $_SERVER;
        $raw = (string) ($env['SERVER_SOFTWARE'] ?? '');
        $lower = strtolower($raw);

        if ($raw === '' && php_sapi_name() === 'cli-server') {
            return 'PHP Built-in Server';
        }
        if (str_contains($lower, 'openlitespeed')) {
            return 'OpenLiteSpeed';
        }
        if (str_contains($lower, 'litespeed')) {
            return 'LiteSpeed';
        }
        if (str_contains($lower, 'apache')) {
            return 'Apache';
        }
        if (str_contains($lower, 'nginx')) {
            return 'Nginx';
        }
        if (str_contains($lower, 'microsoft-iis')) {
            return 'IIS';
        }
        if (str_contains($lower, 'php')) {
            return 'PHP Built-in Server';
        }

        return $raw !== '' ? $raw : 'Unknown';
    }

    public function isServingFromPublic(?array $server = null, ?string $publicPath = null): bool
    {
        $env = $server ?? $_SERVER;
        $script = str_replace('\\', '/', (string) ($env['SCRIPT_FILENAME'] ?? ''));
        $docRoot = rtrim(str_replace('\\', '/', (string) ($env['DOCUMENT_ROOT'] ?? '')), '/');
        $resolvedPublic = rtrim(str_replace('\\', '/', $publicPath ?? public_path()), '/');

        if ($script !== '') {
            if (str_ends_with($script, '/public/index.php')) {
                return true;
            }
            if ($docRoot !== '' && str_ends_with($docRoot, '/public')) {
                return true;
            }
            if (str_ends_with($script, '/index.php') && ! str_ends_with($script, '/public/index.php') && ! str_contains($script, '/artisan')) {
                return false;
            }
        }

        if ($docRoot !== '' && $resolvedPublic !== '') {
            return strtolower($docRoot) === strtolower($resolvedPublic);
        }

        return true;
    }

    public function isBehindProxy(Request $request): bool
    {
        $cfVisitor = (string) $request->header('CF-Visitor', '');

        return $request->headers->has('X-Forwarded-Proto')
            || $request->headers->has('X-Forwarded-For')
            || $request->headers->has('X-Real-IP')
            || $cfVisitor !== '';
    }

    public function isHttpsDetected(Request $request): bool
    {
        if ($request->isSecure()) {
            return true;
        }

        $proto = strtolower((string) $request->header('X-Forwarded-Proto', ''));
        if ($proto === 'https') {
            return true;
        }

        $cfVisitor = (string) $request->header('CF-Visitor', '');

        return str_contains(strtolower($cfVisitor), '"https"');
    }

    public function detectAppUrl(Request $request): string
    {
        $scheme = $this->isHttpsDetected($request) ? 'https' : $request->getScheme();
        $host = $request->getHttpHost();

        return $scheme.'://'.$host.$request->getBaseUrl();
    }

    public function detectPhpCliBinary(): string
    {
        $candidates = [
            '/usr/local/bin/ea-php84',
            '/usr/local/bin/ea-php83',
            '/usr/local/bin/ea-php82',
            '/opt/cpanel/ea-php84/root/usr/bin/php',
            '/opt/cpanel/ea-php83/root/usr/bin/php',
            '/opt/cpanel/ea-php82/root/usr/bin/php',
            '/opt/plesk/php/8.4/bin/php',
            '/opt/plesk/php/8.3/bin/php',
            '/opt/plesk/php/8.2/bin/php',
            '/usr/local/lsws/lsphp83/bin/php',
            '/usr/local/lsws/lsphp82/bin/php',
            '/usr/bin/php8.4',
            '/usr/bin/php8.3',
            '/usr/bin/php8.2',
        ];

        foreach ($candidates as $path) {
            if (@is_file($path) && @is_executable($path)) {
                return $path;
            }
        }

        if (defined('PHP_BINARY') && PHP_BINARY !== '') {
            $binary = str_replace('\\', '/', PHP_BINARY);
            if (! preg_match('#(php-fpm|php-cgi|lsphp|httpd)#i', basename($binary))) {
                return PHP_BINARY;
            }
        }

        return 'php';
    }

    public function cronCommand(?string $basePath = null, ?string $phpBinary = null): string
    {
        $path = $basePath ?? base_path();
        $php = $phpBinary ?? $this->detectPhpCliBinary();

        return "* * * * * cd \"{$path}\" && \"{$php}\" artisan schedule:run >> /dev/null 2>&1";
    }

    public function isFunctionDisabled(string $functionName): bool
    {
        $disabled = array_filter(array_map('trim', explode(',', (string) ini_get('disable_functions'))));

        return in_array($functionName, $disabled, true) || ! function_exists($functionName);
    }

    /**
     * @return array<int, array{label: string, current: string, recommended: string, status: string, hint: string}>
     */
    public function phpDiagnostics(): array
    {
        $memoryRaw = (string) ini_get('memory_limit');
        $memoryBytes = $this->parseIniBytes($memoryRaw);
        $memoryOk = $memoryBytes === -1 || $memoryBytes >= 128 * 1024 * 1024;

        $maxExec = (int) ini_get('max_execution_time');
        $maxExecOk = $maxExec === 0 || $maxExec >= 60;

        $uploadMax = (string) ini_get('upload_max_filesize');
        $uploadOk = $this->parseIniBytes($uploadMax) >= 8 * 1024 * 1024;

        $postMax = (string) ini_get('post_max_size');
        $postOk = $this->parseIniBytes($postMax) >= 8 * 1024 * 1024;

        $symlinkDisabled = $this->isFunctionDisabled('symlink');
        $allowUrlFopen = filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN);

        return [
            [
                'label' => 'PHP Memory Limit',
                'current' => $memoryRaw ?: 'Default',
                'recommended' => '128M+',
                'status' => $memoryOk ? 'ok' : 'warning',
                'hint' => 'Increase memory_limit in MultiPHP INI Editor if migrations or imports run out of memory.',
            ],
            [
                'label' => 'Max Execution Time',
                'current' => $maxExec === 0 ? 'Unlimited' : $maxExec.'s',
                'recommended' => '60s+',
                'status' => $maxExecOk ? 'ok' : 'warning',
                'hint' => 'Migrations and PDF generation perform best with max_execution_time >= 60s.',
            ],
            [
                'label' => 'Upload / Post Max Size',
                'current' => $uploadMax.' / '.$postMax,
                'recommended' => '8M+ / 8M+',
                'status' => ($uploadOk && $postOk) ? 'ok' : 'warning',
                'hint' => 'Increase upload_max_filesize & post_max_size to allow larger asset documents and CSV imports.',
            ],
            [
                'label' => 'symlink() Function',
                'current' => $symlinkDisabled ? 'Disabled (safe fallback active)' : 'Enabled',
                'recommended' => 'Optional',
                'status' => $symlinkDisabled ? 'warning' : 'ok',
                'hint' => 'Even if symlink() is disabled on shared hosting, uploaded files serve securely via /media.',
            ],
            [
                'label' => 'allow_url_fopen',
                'current' => $allowUrlFopen ? 'Enabled' : 'Disabled',
                'recommended' => 'Enabled (for Stripe/SMTP/updates)',
                'status' => $allowUrlFopen ? 'ok' : 'warning',
                'hint' => 'Recommended for remote update checks and gateway integrations.',
            ],
        ];
    }

    /**
     * @return array{symlink_active: bool, symlink_disabled: bool, media_route_active: bool}
     */
    public function mediaDeliveryStatus(): array
    {
        $storagePublic = public_path('storage');

        return [
            'symlink_active' => file_exists($storagePublic) && is_link($storagePublic),
            'symlink_disabled' => $this->isFunctionDisabled('symlink'),
            'media_route_active' => true,
        ];
    }

    /**
     * @return array<string, array{title: string, steps: array<int, string>}>
     */
    public function panelGuides(?string $basePath = null, ?string $phpBinary = null): array
    {
        $path = $basePath ?? base_path();
        $php = $phpBinary ?? $this->detectPhpCliBinary();
        $cron = $this->cronCommand($path, $php);

        return [
            'cpanel' => [
                'title' => 'cPanel / WHM',
                'steps' => [
                    "Point your domain Document Root to <code>{$path}/public</code> in <strong>Domains</strong> (or keep the included root <code>.htaccess</code> if uploaded into <code>public_html</code>).",
                    'Open <strong>MultiPHP Manager / Select PHP Version</strong> and verify PHP 8.2+ with <code>pdo_mysql</code>, <code>mbstring</code>, <code>zip</code>, and <code>gd</code>.',
                    'Create the MySQL database and user via <strong>MySQL Databases</strong> (database names use <code>cpaneluser_dbname</code> prefix).',
                    "Add a Cron Job running every minute: <code>{$cron}</code>.",
                ],
            ],
            'plesk' => [
                'title' => 'Plesk',
                'steps' => [
                    'Open <strong>Hosting Settings</strong> and set Document Root to <code>httpdocs/public</code> (or your app <code>public/</code> subfolder).',
                    'Under <strong>PHP Settings</strong>, choose PHP 8.2+ FPM and set <code>memory_limit = 256M</code>.',
                    'Under <strong>Scheduled Tasks</strong>, create a "Run a PHP script" or "Run a command" task every minute using your Plesk PHP CLI binary.',
                ],
            ],
            'directadmin' => [
                'title' => 'DirectAdmin',
                'steps' => [
                    'Go to <strong>Domain Setup → Document Root</strong> (or use the included root <code>.htaccess</code> in <code>public_html</code>).',
                    'Create database and DB user in <strong>MySQL Management</strong> with host <code>localhost</code>.',
                    "Register a Cron Job under <strong>Advanced Features → Cronjobs</strong>: <code>{$cron}</code>.",
                ],
            ],
            'cloudpanel' => [
                'title' => 'CloudPanel',
                'steps' => [
                    'Add a PHP site (PHP 8.2+) and set Root Directory to <code>public</code> inside your site folder.',
                    'Find database host, name, username, and password under <strong>Site → Databases</strong>.',
                    "Add the Laravel scheduler under <strong>Site → Cron Jobs</strong>: <code>{$cron}</code>.",
                ],
            ],
            'cyberpanel' => [
                'title' => 'CyberPanel / OpenLiteSpeed',
                'steps' => [
                    'Ensure vHost Rewrite Rules / Auto Load from <code>.htaccess</code> are enabled in OpenLiteSpeed.',
                    'Point Document Root to <code>public_html/public</code> or keep the included root <code>.htaccess</code>.',
                    'Use <strong>PHP → Edit PHP Configs</strong> to select PHP 8.2+ and set <code>max_execution_time = 120</code>.',
                ],
            ],
            'aapanel' => [
                'title' => 'aaPanel',
                'steps' => [
                    'In Website Settings → <strong>Site directory</strong>, set Running Directory to <code>/public</code> and choose URL Rewrite preset <code>laravel5</code>.',
                    'Remove <code>putenv</code> or <code>symlink</code> restrictions only if needed (built-in <code>/media</code> fallback avoids symlink dependency).',
                    'Add a Shell Script cron job running every 1 minute for <code>php artisan schedule:run</code>.',
                ],
            ],
            'hestiacp' => [
                'title' => 'HestiaCP / VPS',
                'steps' => [
                    'Set Web Template to PHP 8.2+ and point Custom Document Root to <code>/public</code>.',
                    'Enable SSL (Let\'s Encrypt) and set <code>FORCE_HTTPS=true</code> if running behind Nginx SSL termination.',
                    "Add scheduler cron under <strong>Cron</strong> tab: <code>{$cron}</code>.",
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(Request $request): array
    {
        $panel = $this->detectPanel();

        return [
            'panel' => $panel,
            'web_server' => $this->detectWebServer(),
            'php_version' => PHP_VERSION,
            'php_cli' => $this->detectPhpCliBinary(),
            'serving_from_public' => $this->isServingFromPublic(),
            'behind_proxy' => $this->isBehindProxy($request),
            'https_detected' => $this->isHttpsDetected($request),
            'detected_url' => $this->detectAppUrl($request),
            'cron_command' => $this->cronCommand(),
            'media_status' => $this->mediaDeliveryStatus(),
        ];
    }

    /**
     * @return array{key: string, name: string, default_db_host: string, db_hint: string, docroot_hint: string, cron_hint: string}
     */
    protected function panelMeta(string $key): array
    {
        return match ($key) {
            'cpanel' => [
                'key' => 'cpanel',
                'name' => 'cPanel / WHM',
                'default_db_host' => 'localhost',
                'db_hint' => 'In cPanel, database and user names include your account prefix (e.g. cpuser_dbname). Use localhost for socket connections.',
                'docroot_hint' => 'Set Domain Document Root to public/ or keep the included root .htaccess in public_html.',
                'cron_hint' => 'Add the cron command in cPanel -> Advanced -> Cron Jobs using EasyApache PHP CLI.',
            ],
            'plesk' => [
                'key' => 'plesk',
                'name' => 'Plesk',
                'default_db_host' => 'localhost',
                'db_hint' => 'Create database & user under Plesk -> Databases and use localhost (or the local MariaDB host).',
                'docroot_hint' => 'Set Hosting Settings -> Document Root to httpdocs/public.',
                'cron_hint' => 'Configure under Websites & Domains -> Scheduled Tasks.',
            ],
            'directadmin' => [
                'key' => 'directadmin',
                'name' => 'DirectAdmin',
                'default_db_host' => 'localhost',
                'db_hint' => 'DirectAdmin prefixes DB and username with your account username (e.g. dauser_db). Host is localhost.',
                'docroot_hint' => 'Point domain Document Root to public/ or rely on root .htaccess.',
                'cron_hint' => 'Add under Advanced Features -> Cronjobs.',
            ],
            'cloudpanel' => [
                'key' => 'cloudpanel',
                'name' => 'CloudPanel',
                'default_db_host' => '127.0.0.1',
                'db_hint' => 'Create the database in Site -> Databases and connect with 127.0.0.1.',
                'docroot_hint' => 'Set CloudPanel Site Root Directory to htdocs/your-app/public.',
                'cron_hint' => 'Add under Site -> Cron Jobs.',
            ],
            'cyberpanel' => [
                'key' => 'cyberpanel',
                'name' => 'CyberPanel / LiteSpeed',
                'default_db_host' => 'localhost',
                'db_hint' => 'Create the database in Databases -> Create Database.',
                'docroot_hint' => 'Ensure OpenLiteSpeed loads .htaccess rewrite rules or point docroot to public/.',
                'cron_hint' => 'Add the schedule:run command in system cron or CyberPanel Cron Jobs.',
            ],
            'aapanel' => [
                'key' => 'aapanel',
                'name' => 'aaPanel',
                'default_db_host' => '127.0.0.1',
                'db_hint' => 'Create MySQL database under aaPanel -> Databases.',
                'docroot_hint' => 'Set Running Directory to /public and URL Rewrite preset to laravel5.',
                'cron_hint' => 'Add a Shell Script cron job in aaPanel -> Cron.',
            ],
            'hestiacp' => [
                'key' => 'hestiacp',
                'name' => 'HestiaCP',
                'default_db_host' => 'localhost',
                'db_hint' => 'Create database under HestiaCP -> DB tab.',
                'docroot_hint' => 'Point custom document root to /public.',
                'cron_hint' => 'Add scheduler job under HestiaCP -> Cron.',
            ],
            default => [
                'key' => 'vps',
                'name' => 'VPS / Dedicated / Local',
                'default_db_host' => '127.0.0.1',
                'db_hint' => 'Create the database via MySQL CLI, phpMyAdmin, or Adminer before continuing.',
                'docroot_hint' => 'Point Nginx/Apache root directly to the public/ folder.',
                'cron_hint' => 'Add "* * * * * cd ... && php artisan schedule:run" to crontab -e.',
            ],
        };
    }

    protected function parseIniBytes(string $value): int
    {
        $trimmed = trim($value);
        if ($trimmed === '' || $trimmed === '-1') {
            return -1;
        }

        $unit = strtolower(substr($trimmed, -1));
        $number = (int) $trimmed;

        return match ($unit) {
            'g' => $number * 1024 * 1024 * 1024,
            'm' => $number * 1024 * 1024,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
