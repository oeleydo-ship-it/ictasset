<?php
/**
 * ============================================================
 * ICT Asset Management – Live Server Setup & Fix Script v2
 * ============================================================
 * Upload this file to your project's  public/  folder.
 * Access it once via browser:  https://yourdomain.com/server-setup.php
 *
 * ⚠  DELETE THIS FILE immediately after use.
 * ============================================================
 */

// ── Read .env ────────────────────────────────────────────────────────────────
$envFile = dirname(__DIR__) . '/.env';
$env     = [];
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $env[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
    }
}

$appName    = $env['APP_NAME']    ?? 'ICT Asset Management';
$appVersion = $env['APP_VERSION'] ?? '–';
$appUrl     = $env['APP_URL']     ?? '–';
$appEnv     = $env['APP_ENV']     ?? 'unknown';

// ── Paths ─────────────────────────────────────────────────────────────────────
$publicDir   = __DIR__;                              // The actual public/ directory this file lives in
$root        = dirname($publicDir);                  // Laravel project root (one level up)
$storageSrc  = $root . '/storage/app/public';        // True storage source
$storageDest = $publicDir . '/storage';              // Where symlink should be

$results  = [];
$warnings = [];

// ── Helper: recursive copy ───────────────────────────────────────────────────
function rcopy(string $src, string $dst): bool
{
    if (!is_dir($src)) return false;
    if (!is_dir($dst)) @mkdir($dst, 0775, true);
    $items = array_diff(scandir($src), ['.', '..']);
    foreach ($items as $item) {
        $s = $src . '/' . $item;
        $d = $dst . '/' . $item;
        if (is_dir($s)) {
            rcopy($s, $d);
        } else {
            if (!file_exists($d)) @copy($s, $d);
        }
    }
    return true;
}

// ── Helper: recursive delete empty dirs ─────────────────────────────────────
function rrmdir(string $dir): bool
{
    if (!is_dir($dir)) return false;
    $items = array_diff(scandir($dir), ['.', '..']);
    foreach ($items as $item) {
        $path = $dir . '/' . $item;
        is_dir($path) ? rrmdir($path) : @unlink($path);
    }
    return @rmdir($dir);
}

// ══════════════════════════════════════════════════════════════════════════════
// TASK 1 – Fix the storage symlink
//   Handles 3 cases:
//   (a) Already a valid symlink  → nothing to do
//   (b) Real directory exists    → migrate files, remove dir, create symlink
//   (c) Nothing exists           → create symlink directly
// ══════════════════════════════════════════════════════════════════════════════
$symlinkLog  = [];
$symlinkOk   = false;

if (is_link($storageDest)) {
    // ── (a) symlink already exists ───────────────────────────────────────────
    $symlinkOk  = true;
    $symlinkLog = [['ok', 'Symlink already exists → ' . readlink($storageDest)]];

} elseif (is_dir($storageDest) && !is_link($storageDest)) {
    // ── (b) real directory – migrate then replace with symlink ───────────────
    $symlinkLog[] = ['warn', 'Real directory found at public/storage – migrating files to storage/app/public …'];

    // Ensure true source exists
    if (!is_dir($storageSrc)) {
        @mkdir($storageSrc, 0775, true);
        $symlinkLog[] = ['ok', 'Created storage/app/public directory.'];
    }

    // Copy files from the real dir into proper storage
    if (rcopy($storageDest, $storageSrc)) {
        $symlinkLog[] = ['ok', 'Files migrated from public/storage/ → storage/app/public/'];
    } else {
        $symlinkLog[] = ['warn', 'Could not migrate files (directory may be empty).'];
    }

    // Remove the real directory
    if (rrmdir($storageDest)) {
        $symlinkLog[] = ['ok', 'Removed real public/storage/ directory.'];
    } else {
        $symlinkLog[] = ['fail', 'Could not remove public/storage/ directory. Try: rm -rf ' . $storageDest];
    }

    // Create the symlink
    if (!file_exists($storageDest)) {
        if (@symlink($storageSrc, $storageDest)) {
            $symlinkLog[] = ['ok', 'Symlink created: public/storage → storage/app/public ✔'];
            $symlinkOk = true;
        } else {
            $symlinkLog[] = ['fail', 'symlink() failed – use the nginx alias fix shown below.'];
        }
    } else {
        $symlinkLog[] = ['fail', 'public/storage still exists after removal attempt. SSH required.'];
    }

} else {
    // ── (c) nothing exists – create symlink directly ─────────────────────────
    if (!is_dir($storageSrc)) {
        @mkdir($storageSrc, 0775, true);
        $symlinkLog[] = ['ok', 'Created storage/app/public directory.'];
    }
    if (@symlink($storageSrc, $storageDest)) {
        $symlinkLog[] = ['ok', 'Symlink created: public/storage → storage/app/public ✔'];
        $symlinkOk = true;
    } else {
        $symlinkLog[] = ['fail', 'symlink() failed – use the nginx alias fix shown below.'];
    }
}

// ══════════════════════════════════════════════════════════════════════════════
// TASK 2 – Ensure all storage subdirectories exist
// ══════════════════════════════════════════════════════════════════════════════
$storageDirs = [
    'assets/documents', 'assets/images',
    'avatars', 'consumables', 'employees',
    'settings', 'users',
];
$dirResults = [];
foreach ($storageDirs as $dir) {
    $path = $storageSrc . '/' . $dir;
    if (!is_dir($path)) {
        $dirResults[$dir] = @mkdir($path, 0775, true) ? 'created' : 'failed';
    } else {
        $dirResults[$dir] = 'exists';
    }
}

// ══════════════════════════════════════════════════════════════════════════════
// TASK 3 – Fix permissions
// ══════════════════════════════════════════════════════════════════════════════
$permDirs = [
    $root . '/storage',
    $root . '/storage/app',
    $root . '/storage/app/public',
    $root . '/storage/app/private',
    $root . '/storage/framework',
    $root . '/storage/framework/cache',
    $root . '/storage/framework/sessions',
    $root . '/storage/framework/views',
    $root . '/storage/logs',
    $root . '/bootstrap/cache',
];
$permFailed = [];
foreach ($permDirs as $dir) {
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    if (is_dir($dir) && !@chmod($dir, 0775)) $permFailed[] = basename($dir);
}
$permResult = $permFailed
    ? ['warn', 'Could not chmod: ' . implode(', ', $permFailed) . '. Fix via SSH.']
    : ['ok',   'Permissions 775 applied to all storage & cache dirs.'];

// ══════════════════════════════════════════════════════════════════════════════
// TASK 4 – Clear caches
// ══════════════════════════════════════════════════════════════════════════════
$cleared = [];
$configCache = $root . '/bootstrap/cache/config.php';
if (file_exists($configCache) && @unlink($configCache)) $cleared[] = 'config';
foreach (glob($root . '/bootstrap/cache/routes*.php') ?: [] as $f) {
    if (@unlink($f)) $cleared[] = 'routes';
}
foreach (glob($root . '/storage/framework/views/*.php') ?: [] as $f) {
    @unlink($f); $cleared[] = 'view';
}
$cacheData = $root . '/storage/framework/cache/data';
if (is_dir($cacheData)) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($cacheData, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) { if ($f->isFile()) @unlink($f->getPathname()); }
    $cleared[] = 'file-cache';
}
$cacheResult = $cleared
    ? ['ok',  'Cleared: ' . implode(', ', array_unique($cleared)) . '.']
    : ['ok',  'No stale cache files found.'];

// ══════════════════════════════════════════════════════════════════════════════
// TASK 5 – Detect & fix .env APP_URL mismatch
// ══════════════════════════════════════════════════════════════════════════════
$detectedUrl  = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
              . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$envUrl       = rtrim($appUrl, '/');
$urlMismatch  = rtrim($detectedUrl, '/') !== $envUrl;

// ══════════════════════════════════════════════════════════════════════════════
// PHP requirements & writable check
// ══════════════════════════════════════════════════════════════════════════════
$reqs = [
    'PHP >= 8.2'        => version_compare(PHP_VERSION, '8.2.0', '>='),
    'BCMath'            => extension_loaded('bcmath'),
    'Ctype'             => extension_loaded('ctype'),
    'JSON'              => extension_loaded('json'),
    'Mbstring'          => extension_loaded('mbstring'),
    'OpenSSL'           => extension_loaded('openssl'),
    'PDO'               => extension_loaded('pdo'),
    'PDO MySQL'         => extension_loaded('pdo_mysql'),
    'Tokenizer'         => extension_loaded('tokenizer'),
    'XML'               => extension_loaded('xml'),
    'Fileinfo'          => extension_loaded('fileinfo'),
    'Zip'               => extension_loaded('zip'),
    'cURL'              => extension_loaded('curl'),
    'GD'                => extension_loaded('gd'),
    'symlink() allowed' => function_exists('symlink'),
];
$writable = [
    'storage/app'       => is_writable($root . '/storage/app'),
    'storage/framework' => is_writable($root . '/storage/framework'),
    'storage/logs'      => is_writable($root . '/storage/logs'),
    'bootstrap/cache'   => is_writable($root . '/bootstrap/cache'),
    'public/'           => is_writable($publicDir),
];
$allReqsPassed = !in_array(false, $reqs, true);
$allWritable   = !in_array(false, $writable, true);

// Final symlink verification after all tasks
$symlinkVerified = is_link($storageDest) && file_exists($storageDest);
$allGood = $symlinkVerified && $allReqsPassed && $allWritable;

// Actual paths (from server)
$actualProjectRoot = $root;
$actualPublicDir   = $publicDir;
$actualStorageSrc  = $storageSrc;
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Server Setup – <?= htmlspecialchars($appName) ?></title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;background:#f0f2f5;color:#1a1a2e;min-height:100vh}
.header{background:linear-gradient(135deg,#4361ee 0%,#3a0ca3 100%);color:#fff;padding:30px 24px 26px;text-align:center}
.header h1{font-size:24px;font-weight:700;margin-bottom:4px;letter-spacing:-.3px}
.header p{font-size:13px;opacity:.8;margin-bottom:8px}
.badge{display:inline-block;background:rgba(255,255,255,.18);border-radius:20px;padding:3px 14px;font-size:12px}
.container{max-width:820px;margin:0 auto;padding:24px 16px 40px}
.card{background:#fff;border-radius:14px;box-shadow:0 2px 12px rgba(0,0,0,.07);margin-bottom:20px;overflow:hidden}
.card-header{padding:15px 20px;border-bottom:1px solid #f0f0f0;display:flex;align-items:center;gap:10px}
.card-header h2{font-size:15px;font-weight:600;color:#1a1a2e}
.card-body{padding:18px 20px}
/* Alert banners */
.alert{border-radius:10px;margin-bottom:18px;padding:14px 18px;font-size:13px;display:flex;gap:12px;align-items:flex-start;border:1px solid}
.alert-success{background:#f0fdf4;border-color:#bbf7d0;color:#14532d}
.alert-warning{background:#fffbeb;border-color:#fde68a;color:#92400e}
.alert-danger {background:#fef2f2;border-color:#fecaca;color:#991b1b}
.alert-info   {background:#eff6ff;border-color:#bfdbfe;color:#1e40af}
.alert-icon{font-size:20px;flex-shrink:0;margin-top:1px}
/* Task rows */
.task-row{display:flex;align-items:flex-start;gap:12px;padding:11px 0;border-bottom:1px solid #f5f5f5}
.task-row:last-child{border-bottom:none}
.task-icon{font-size:17px;margin-top:1px;flex-shrink:0;width:22px;text-align:center}
.task-label{font-size:13px;font-weight:600;min-width:180px;flex-shrink:0;color:#374151}
.task-msg{font-size:13px;color:#4b5563;flex:1;line-height:1.5}
.task-msg code{background:#f3f4f6;padding:1px 6px;border-radius:4px;font-size:12px}
/* Sub-log for symlink steps */
.sub-log{margin-top:8px;padding-left:4px}
.sub-log-item{display:flex;gap:8px;font-size:12px;color:#555;padding:2px 0}
/* Grid */
.req-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(195px,1fr));gap:8px}
.req-item{display:flex;align-items:center;gap:8px;font-size:13px;padding:7px 12px;border-radius:8px}
.req-item.pass{color:#15803d;background:#f0fdf4}
.req-item.fail{color:#b91c1c;background:#fef2f2}
.dir-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(175px,1fr));gap:8px}
.dir-item{font-size:12px;padding:6px 12px;border-radius:8px;display:flex;align-items:center;gap:6px}
.dir-item.exists {color:#1d4ed8;background:#eff6ff}
.dir-item.created{color:#15803d;background:#f0fdf4}
.dir-item.failed {color:#b91c1c;background:#fef2f2}
/* Table */
table{width:100%;border-collapse:collapse;font-size:13px}
th,td{padding:9px 14px;text-align:left;border-bottom:1px solid #f0f0f0}
th{font-weight:600;color:#9ca3af;font-size:11px;text-transform:uppercase;letter-spacing:.06em;background:#fafafa}
/* Sysinfo */
.sysinfo{display:grid;grid-template-columns:1fr 1fr;gap:1px;background:#f0f0f0;border-radius:8px;overflow:hidden}
.sysinfo-cell{background:#fff;padding:10px 14px}
.sysinfo-label{font-size:11px;color:#9ca3af;text-transform:uppercase;letter-spacing:.06em;margin-bottom:2px}
.sysinfo-value{font-size:13px;font-weight:600;color:#1a1a2e;word-break:break-all}
/* Code block */
.cmd-box{background:#0f172a;color:#e2e8f0;font-family:'Courier New',Courier,monospace;font-size:12px;padding:16px 18px;border-radius:10px;margin-top:10px;line-height:2;overflow-x:auto}
.cmd-box .cmt{color:#64748b}
.cmd-box .cmd{color:#86efac}
.cmd-box .hi {color:#fbbf24}
/* Path highlight */
.path-box{background:#1e293b;color:#7dd3fc;font-family:monospace;font-size:12px;padding:10px 14px;border-radius:8px;margin:8px 0;word-break:break-all}
/* Delete warning */
.delete-warning{background:linear-gradient(135deg,#ef4444,#b91c1c);color:#fff;border-radius:14px;padding:20px 24px;text-align:center;margin-top:20px}
.delete-warning strong{display:block;font-size:17px;margin-bottom:8px}
.delete-warning code{background:rgba(255,255,255,.2);padding:4px 12px;border-radius:6px;font-size:13px;margin-top:8px;display:inline-block}
@media(max-width:520px){
  .sysinfo{grid-template-columns:1fr}
  .task-row{flex-wrap:wrap}
  .task-label{min-width:100%}
}
</style>
</head>
<body>

<div class="header">
  <h1>⚙️ Server Setup &amp; Fix</h1>
  <p><?= htmlspecialchars($appName) ?> v<?= htmlspecialchars($appVersion) ?></p>
  <span class="badge"><?= htmlspecialchars($appEnv) ?> &nbsp;·&nbsp; <?= htmlspecialchars($appUrl) ?></span>
</div>

<div class="container">

  <?php if ($allGood && $allReqsPassed && $allWritable): ?>
  <div class="alert alert-success">
    <span class="alert-icon">✅</span>
    <div><strong>All checks passed!</strong> The storage symlink is active, all permissions are set, and PHP requirements are met. <strong>Delete this file immediately.</strong></div>
  </div>
  <?php endif; ?>

  <?php if (!$allReqsPassed): ?>
  <div class="alert alert-danger">
    <span class="alert-icon">⛔</span>
    <div><strong>Missing PHP Extensions!</strong> Some required extensions are not installed. Contact your hosting provider.</div>
  </div>
  <?php endif; ?>

  <?php if (!$allWritable): ?>
  <div class="alert alert-warning">
    <span class="alert-icon">⚠️</span>
    <div><strong>Permission Issues.</strong> Some directories are not writable. See the SSH Fix Commands section below.</div>
  </div>
  <?php endif; ?>

  <?php if ($urlMismatch): ?>
  <div class="alert alert-warning">
    <span class="alert-icon">🌐</span>
    <div>
      <strong>APP_URL mismatch detected.</strong><br>
      .env has: <code><?= htmlspecialchars($envUrl) ?></code><br>
      Detected: <code><?= htmlspecialchars($detectedUrl) ?></code><br>
      Update APP_URL in your .env file to match the actual URL, then clear config cache.
    </div>
  </div>
  <?php endif; ?>

  <!-- ── Detected Paths ─────────────────────────────────── -->
  <div class="card">
    <div class="card-header"><span>📍</span><h2>Detected Server Paths</h2></div>
    <div class="card-body">
      <div class="alert alert-info" style="margin-bottom:0">
        <span class="alert-icon">ℹ️</span>
        <div style="line-height:1.8">
          <strong>Project Root:</strong><br>
          <div class="path-box"><?= htmlspecialchars($actualProjectRoot) ?></div>
          <strong>Public Dir (document root):</strong><br>
          <div class="path-box"><?= htmlspecialchars($actualPublicDir) ?></div>
          <strong>Storage Source (storage/app/public):</strong><br>
          <div class="path-box"><?= htmlspecialchars($actualStorageSrc) ?></div>
          <strong>Symlink Target (public/storage):</strong><br>
          <div class="path-box"><?= htmlspecialchars($storageDest) ?></div>
        </div>
      </div>
    </div>
  </div>

  <!-- ── Tasks Executed ────────────────────────────────── -->
  <div class="card">
    <div class="card-header"><span>🛠️</span><h2>Tasks Executed</h2></div>
    <div class="card-body" style="padding-top:8px;padding-bottom:8px">

      <!-- Symlink task (multi-step) -->
      <div class="task-row">
        <span class="task-icon"><?= $symlinkOk ? '✅' : (end($symlinkLog)[0] === 'warn' ? '⚠️' : '❌') ?></span>
        <span class="task-label">Storage Symlink</span>
        <div class="task-msg">
          <?php
          $last = end($symlinkLog);
          echo htmlspecialchars($last[1]);
          if (count($symlinkLog) > 1):
          ?>
          <div class="sub-log">
            <?php foreach ($symlinkLog as $i => $entry): if ($i === count($symlinkLog)-1) continue; ?>
            <div class="sub-log-item">
              <span><?= $entry[0]==='ok' ? '↳ ✔' : ($entry[0]==='warn' ? '↳ ⚠' : '↳ ✖') ?></span>
              <span><?= htmlspecialchars($entry[1]) ?></span>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Permissions -->
      <div class="task-row">
        <span class="task-icon"><?= $permResult[0]==='ok' ? '✅' : '⚠️' ?></span>
        <span class="task-label">Permissions</span>
        <span class="task-msg"><?= htmlspecialchars($permResult[1]) ?></span>
      </div>

      <!-- Caches -->
      <div class="task-row">
        <span class="task-icon"><?= $cacheResult[0]==='ok' ? '✅' : '⚠️' ?></span>
        <span class="task-label">Cache Cleared</span>
        <span class="task-msg"><?= htmlspecialchars($cacheResult[1]) ?></span>
      </div>

    </div>
  </div>

  <!-- ── Symlink Verification ───────────────────────────── -->
  <div class="card">
    <div class="card-header"><span>🔗</span><h2>Symlink Verification</h2></div>
    <div class="card-body" style="padding-top:8px;padding-bottom:8px">
      <?php
      $isLink      = is_link($storageDest);
      $linkTarget  = $isLink ? readlink($storageDest) : null;
      $targetOk    = $isLink && file_exists($storageDest);
      $isRealDir   = !$isLink && is_dir($storageDest);
      ?>
      <div class="task-row">
        <span class="task-icon"><?= $isLink && $targetOk ? '✅' : ($isRealDir ? '⚠️' : '❌') ?></span>
        <span class="task-label">public/storage</span>
        <span class="task-msg">
          <?php if ($isLink && $targetOk): ?>
            Symlink active → <code><?= htmlspecialchars($linkTarget) ?></code> <strong style="color:#16a34a">(working ✔)</strong>
          <?php elseif ($isLink && !$targetOk): ?>
            Symlink exists but <strong style="color:#dc2626">target is missing!</strong> → <code><?= htmlspecialchars($linkTarget) ?></code>
          <?php elseif ($isRealDir): ?>
            Still a real directory (removal may have failed – SSH needed). Run: <code>rm -rf <?= htmlspecialchars($storageDest) ?></code>
          <?php else: ?>
            Does not exist. Symlink creation failed.
          <?php endif; ?>
        </span>
      </div>
      <div class="task-row">
        <span class="task-icon"><?= function_exists('symlink') ? '✅' : '⚠️' ?></span>
        <span class="task-label">symlink() available</span>
        <span class="task-msg"><?= function_exists('symlink') ? 'Yes – PHP can create symlinks.' : '<strong>Disabled</strong> – use the nginx alias fix shown in SSH commands.' ?></span>
      </div>
      <div class="task-row">
        <span class="task-icon"><?= is_dir($storageSrc) ? '✅' : '❌' ?></span>
        <span class="task-label">storage/app/public</span>
        <span class="task-msg">
          <?= is_dir($storageSrc) ? '<strong style="color:#16a34a">Exists ✔</strong>' : '<strong style="color:#dc2626">Missing!</strong>' ?>
          &nbsp;<code><?= htmlspecialchars($storageSrc) ?></code>
        </span>
      </div>
    </div>
  </div>

  <!-- ── Storage Subdirectories ─────────────────────────── -->
  <div class="card">
    <div class="card-header"><span>📁</span><h2>Storage Subdirectories</h2></div>
    <div class="card-body">
      <div class="dir-grid">
        <?php foreach ($dirResults as $dir => $status): ?>
        <div class="dir-item <?= $status ?>">
          <?= $status === 'exists' ? '📂' : ($status === 'created' ? '✅' : '❌') ?>
          <?= htmlspecialchars($dir) ?> <small>(<?= $status ?>)</small>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- ── Directory Permissions ──────────────────────────── -->
  <div class="card">
    <div class="card-header"><span>✏️</span><h2>Directory Permissions</h2></div>
    <div class="card-body" style="padding:0">
      <table>
        <thead><tr><th>Directory</th><th>Writable</th></tr></thead>
        <tbody>
          <?php foreach ($writable as $dir => $ok): ?>
          <tr>
            <td><code><?= htmlspecialchars($dir) ?></code></td>
            <td><?= $ok ? '<span style="color:#16a34a">✔ Yes</span>' : '<span style="color:#dc2626">✖ No – chmod 775 required</span>' ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- ── PHP Requirements ───────────────────────────────── -->
  <div class="card">
    <div class="card-header"><span>🧩</span><h2>PHP Requirements</h2></div>
    <div class="card-body">
      <div class="req-grid">
        <?php foreach ($reqs as $label => $passed): ?>
        <div class="req-item <?= $passed ? 'pass' : 'fail' ?>">
          <?= $passed ? '✔' : '✖' ?> <?= htmlspecialchars($label) ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- ── System Information ─────────────────────────────── -->
  <div class="card">
    <div class="card-header"><span>💻</span><h2>System Information</h2></div>
    <div class="card-body">
      <?php
      $info = [
        'PHP Version'      => PHP_VERSION,
        'OS'               => PHP_OS_FAMILY,
        'Server Software'  => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
        'Document Root'    => $_SERVER['DOCUMENT_ROOT']   ?? 'Unknown',
        'Project Root'     => $root,
        'Max Upload'       => ini_get('upload_max_filesize'),
        'Max POST'         => ini_get('post_max_size'),
        'Memory Limit'     => ini_get('memory_limit'),
        'Disk Free'        => function_exists('disk_free_space') ? round(disk_free_space('/') / 1073741824, 2) . ' GB' : 'N/A',
        'Disk Total'       => function_exists('disk_total_space') ? round(disk_total_space('/') / 1073741824, 2) . ' GB' : 'N/A',
      ];
      ?>
      <div class="sysinfo">
        <?php foreach ($info as $k => $v): ?>
        <div class="sysinfo-cell">
          <div class="sysinfo-label"><?= htmlspecialchars($k) ?></div>
          <div class="sysinfo-value"><?= htmlspecialchars($v) ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- ── SSH Fix Commands ───────────────────────────────── -->
  <div class="card">
    <div class="card-header"><span>🖥️</span><h2>SSH Fix Commands</h2></div>
    <div class="card-body">
      <p style="font-size:13px;color:#6b7280;margin-bottom:12px">
        Use these commands if the script above could not fix everything automatically.
        Your actual project root on this server is highlighted in yellow.
      </p>
      <div class="cmd-box">
        <span class="cmt"># Navigate to your project root</span><br>
        <span class="cmd">cd <span class="hi"><?= htmlspecialchars($actualProjectRoot) ?></span></span><br><br>

        <span class="cmt"># Remove the old real directory (if symlink task above failed)</span><br>
        <span class="cmd">rm -rf <span class="hi"><?= htmlspecialchars($storageDest) ?></span></span><br><br>

        <span class="cmt"># Re-create the symlink</span><br>
        <span class="cmd">php artisan storage:link --force</span><br><br>

        <span class="cmt"># OR create symlink manually (if artisan fails)</span><br>
        <span class="cmd">ln -s <span class="hi"><?= htmlspecialchars($actualStorageSrc) ?></span> <span class="hi"><?= htmlspecialchars($storageDest) ?></span></span><br><br>

        <span class="cmt"># Fix ownership (replace www-data with your nginx/apache user)</span><br>
        <span class="cmd">sudo chown -R www-data:www-data storage bootstrap/cache</span><br><br>

        <span class="cmt"># Fix permissions</span><br>
        <span class="cmd">sudo chmod -R 775 storage bootstrap/cache</span><br><br>

        <span class="cmt"># Clear & rebuild caches</span><br>
        <span class="cmd">php artisan optimize:clear</span><br>
        <span class="cmd">php artisan config:cache && php artisan route:cache && php artisan view:cache</span><br><br>

        <span class="cmt"># ⚠ Delete this file!</span><br>
        <span class="cmd">rm <span class="hi"><?= htmlspecialchars($publicDir) ?></span>/server-setup.php</span>
      </div>

      <p style="font-size:13px;color:#6b7280;margin:16px 0 8px"><strong>If nginx blocks symlinks</strong> — add this to your nginx site config:</p>
      <div class="cmd-box">
        <span class="cmt"># Add inside your server { } block:</span><br>
        <span class="cmd">location /storage/ {</span><br>
        <span class="cmd">&nbsp;&nbsp;&nbsp;&nbsp;alias <span class="hi"><?= htmlspecialchars($actualStorageSrc) ?>/</span>;</span><br>
        <span class="cmd">&nbsp;&nbsp;&nbsp;&nbsp;try_files $uri =404;</span><br>
        <span class="cmd">&nbsp;&nbsp;&nbsp;&nbsp;expires 1d;</span><br>
        <span class="cmd">}</span><br><br>
        <span class="cmt"># Reload nginx:</span><br>
        <span class="cmd">sudo nginx -t &amp;&amp; sudo systemctl reload nginx</span>
      </div>
    </div>
  </div>

  <div class="delete-warning">
    <strong>🗑️ DELETE THIS FILE IMMEDIATELY AFTER USE</strong>
    This file exposes server paths and configuration details.<br>Remove it via SSH or file manager:
    <br><code><?= htmlspecialchars($publicDir) ?>/server-setup.php</code>
  </div>

</div>
</body>
</html>
