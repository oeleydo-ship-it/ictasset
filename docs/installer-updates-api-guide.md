# Installer, Auto-Update, and Update API Guide

## Overview

This project includes:

- An **installation wizard** at `/install`
- An **admin update panel** at `/admin/updates`
- Support for updates from:
  - remote update API
  - direct ZIP URL
  - uploaded ZIP file
- Automatic:
  - backup creation
  - file extraction and replacement
  - database migration execution
  - version update in `.env`
  - rollback from backup

---

# 1. Auto Installation Guide

## Installer URL

Open the application in a browser and visit:

```text
https://your-domain.com/install
```

The installer is intended for first-time setup.

## Installation Flow

The installer has 5 main steps:

### Step 1: Welcome

Route:

```text
GET /install
```

Purpose:

- starts the installation process
- explains requirements
- confirms supported hosting environments like cPanel and CloudPanel

### Step 2: Server Requirements

Route:

```text
GET /install/requirements
```

Checks:

- PHP version `>= 8.2`
- PHP extensions:
  - `bcmath`
  - `ctype`
  - `json`
  - `mbstring`
  - `openssl`
  - `pdo`
  - `pdo_mysql`
  - `tokenizer`
  - `xml`
  - `fileinfo`
  - `zip`
  - `curl`
  - `gd`
- writable directories:
  - `storage/app`
  - `storage/framework`
  - `storage/logs`
  - `bootstrap/cache`
  - `public`

### Step 3: Database Configuration

Routes:

```text
GET  /install/database
POST /install/database
```

Supported drivers:

- MySQL
- PostgreSQL
- SQLite

The installer will:

- validate DB credentials
- test the connection
- write the `.env` file
- store values such as:
  - `APP_NAME`
  - `APP_URL`
  - `DB_CONNECTION`
  - `DB_HOST`
  - `DB_PORT`
  - `DB_DATABASE`
  - `DB_USERNAME`
  - `DB_PASSWORD`
  - `APP_VERSION`
  - `APP_BUILD`

### Step 4: Run Migrations

Routes:

```text
GET  /install/migration
POST /install/migration
```

The installer will:

- generate `APP_KEY` if needed
- run `php artisan migrate --force`
- try to create the storage symlink

### Step 5: Create Admin User

Routes:

```text
GET  /install/admin
POST /install/admin
```

The installer creates the first administrator account.

Expected fields:

- `name`
- `email`
- `password`
- `password_confirmation`

### Completion

Route:

```text
GET /install/complete
```

The installer writes:

```text
storage/installed
```

This file marks the application as installed.

## How the Installed Check Works

Installation state is currently determined by:

```text
storage/installed
```

If this file exists:

- `/install*` should no longer be used
- the app is considered installed

## cPanel Setup Notes

Recommended setup:

- upload project files outside or inside `public_html`
- point the domain document root to the Laravel `public/` directory
- create database and DB user in cPanel
- set PHP version to `8.2+`
- enable required PHP extensions
- set writable permissions for `storage/` and `bootstrap/cache/`
- add cron job:

```bash
* * * * * php /home/USERNAME/path-to-project/artisan schedule:run >> /dev/null 2>&1
```

If document root cannot point to `public/`, use a safe web-server redirect strategy. Do not expose the project root directly in production.

## CloudPanel Setup Notes

Recommended setup:

- create a new PHP site
- set the site root to the Laravel `public/` directory
- create database credentials in CloudPanel
- set PHP version to `8.2+`
- add cron job:

```bash
* * * * * cd /home/USER/htdocs/PROJECT && php artisan schedule:run >> /dev/null 2>&1
```

- ensure Nginx root points only to `public/`

---

# 2. Versioning Guide

## Where the Version Lives

The application version is stored in:

### `.env`

```env
APP_VERSION=1.0.0
APP_BUILD=20260312
UPDATE_SERVER_URL=https://updates.example.com/api
UPDATE_LICENSE_KEY=
```

### `config/version.php`

```php
return [
    'current' => env('APP_VERSION', '1.0.0'),
    'build' => env('APP_BUILD', '20260312'),
    'update_url' => env('UPDATE_SERVER_URL', 'https://updates.example.com/api'),
    'license_key' => env('UPDATE_LICENSE_KEY', ''),
    'product' => 'ictasset',
];
```

## How Version Changes During an Update

When an update is applied successfully, the updater modifies `.env`:

- `APP_VERSION`
- `APP_BUILD`

The admin update dashboard reads version info via:

- `config('version.current')`
- `config('version.build')`

---

# 3. Update Package Guide

## ZIP Package Structure

Your update package should look like this:

```text
update-v1.1.0/
├── app/
├── config/
├── database/
│   └── migrations/
├── public/
├── resources/
│   └── views/
├── routes/
└── update.json
```

## `update.json`

`update.json` is optional but recommended.

Place it at the root of the ZIP package.

Example:

```json
{
  "version": "1.1.0",
  "type": "minor",
  "description": "Feature update with new reporting capabilities",
  "changelog": "- Added new asset reports\n- Fixed assignment bug\n- Improved performance",
  "min_php_version": "8.2",
  "requires_migration": true,
  "backup_before": true,
  "release_date": "2026-03-12"
}
```

## Public Key Response

Clients can fetch the trusted verification key from:

```text
GET /api/public-key
```

Example response:

```json
{
  "product": "ictasset",
  "channel": "stable",
  "fingerprint": "sha256 fingerprint",
  "public_key": "-----BEGIN PUBLIC KEY-----..."
}
```

## Fields Currently Used by the App

The current updater reads these fields from `update.json`:

- `description`
- `changelog`
- `type`

Other fields like `version`, `requires_migration`, and `backup_before` are useful for your release process and API design, but are not enforced yet by the current `UpdateService`.

## What the Update Process Does

When applying an update, the app will:

- create a ZIP backup of critical directories
- extract the uploaded/downloaded ZIP
- read `update.json` if present
- copy files into the application
- run database migrations
- clear caches
- update `.env` version values
- mark the update in `update_logs`

## What is Skipped During File Copy

The updater currently skips these paths from the ZIP:

- `update.json`
- `.env`
- `.env.example`
- `storage`
- `vendor`
- `node_modules`
- `.git`

That means:

- do not rely on shipping `vendor/` or `node_modules/`
- do not include production `.env` in update packages

---

# 4. Admin Update Panel Guide

## Admin Routes

All update routes are admin-only:

```text
GET  /admin/updates
GET  /admin/updates/check
POST /admin/updates/download
POST /admin/updates/download-url
POST /admin/updates/upload
POST /admin/updates/{updateLog}/rollback
```

## Available Update Methods

### A. Check Remote Server

The admin panel calls:

```text
GET /admin/updates/check
```

This triggers `UpdateService::checkForUpdates()` which calls your remote API.

### B. Download and Apply From API Response

The admin panel submits:

```text
POST /admin/updates/download
```

Expected form fields:

- `download_url`
- `version`

### C. Download and Apply From Manual URL

The admin panel submits:

```text
POST /admin/updates/download-url
```

Expected form fields:

- `url`
- `version`

### D. Upload ZIP File

The admin panel submits:

```text
POST /admin/updates/upload
```

Expected form fields:

- `update_file`
- `version`

### E. Rollback

The admin panel submits:

```text
POST /admin/updates/{updateLog}/rollback
```

Rollback restores from the saved backup ZIP if available.

### F. Host Signed Releases

The admin updates page now supports hosting signed releases directly from this application.

Use the **Host Signed Release** form to:

- upload a release ZIP
- assign product, version, channel, and type
- generate SHA-256 checksum automatically
- generate an RSA signature automatically
- publish immediately or keep as draft

Published releases are exposed through the update API server.

---

# 5. Remote Update API Guide

## Current API Endpoint Expected by the App

The app currently calls:

```text
POST {UPDATE_SERVER_URL}/check
```

The update server also exposes:

```text
GET {UPDATE_SERVER_URL}/public-key
GET /api/updates/download/{release}
```

Example if `.env` contains:

```env
UPDATE_SERVER_URL=https://updates.example.com/api
```

Then the request target will be:

```text
https://updates.example.com/api/check
```

## Request Payload Sent by the App

The updater sends:

```json
{
  "product": "ictasset",
  "version": "1.0.0",
  "license_key": "YOUR_LICENSE_KEY",
  "php_version": "8.2.x",
  "domain": "your-domain.com"
}
```

## Response Payload Expected by the App

Your API should return JSON like this:

```json
{
  "update_available": true,
  "latest_version": "1.1.0",
  "changelog": "- Added reports\n- Fixed updater issues",
  "download_url": "https://updates.example.com/packages/ictasset-1.1.0.zip",
  "file_size": 10485760,
  "update_type": "minor",
  "min_php_version": "8.2"
}
```

## Minimum Required Response Keys

For the current app implementation, these are the important keys:

- `update_available`
- `latest_version`
- `download_url`

Recommended additional keys:

- `changelog`
- `file_size`
- `update_type`
- `min_php_version`

## Example API Logic

Your remote update API should typically:

- validate `product`
- validate `license_key`
- compare installed version with latest release
- verify domain or license seat if needed
- return the download URL for the matching package

Example flow:

1. Client sends current installed version
2. API checks the latest release for `ictasset`
3. API compares versions
4. API returns either:
   - `update_available: true`
   - or `update_available: false`

## Example Response When No Update Exists

```json
{
  "update_available": false,
  "latest_version": "1.0.0",
  "changelog": "",
  "download_url": "",
  "file_size": 0,
  "update_type": "patch",
  "min_php_version": "8.2"
}
```

---

# 6. Example Update API Implementation

## Laravel Example

Example route on the update server:

```php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/api/check', function (Request $request) {
    $latestVersion = '1.1.0';
    $downloadUrl = 'https://updates.example.com/packages/ictasset-1.1.0.zip';

    $updateAvailable = version_compare($request->input('version', '1.0.0'), $latestVersion, '<');

    return response()->json([
        'update_available' => $updateAvailable,
        'latest_version' => $latestVersion,
        'changelog' => "- Added reports\n- Fixed updater issues",
        'download_url' => $updateAvailable ? $downloadUrl : '',
        'file_size' => 10485760,
        'update_type' => 'minor',
        'min_php_version' => '8.2',
    ]);
});
```

You can extend this with:

- product-based release channels
- license validation
- customer portal integration
- signed download URLs
- release notes from database

In this project, that API server is now already implemented in:

- `routes/api.php`
- `app/Http/Controllers/Api/UpdateApiController.php`
- `app/Models/UpdateRelease.php`

---

# 7. Recommended Production Hardening

## Installer

After installation, you should:

- disable public access to installer routes in production
- rely on `storage/installed`
- optionally add an extra environment flag like `INSTALLER_ENABLED=false`

## Updater

For safer production updates, consider adding:

- package signature verification
- checksum validation
- maintenance mode messaging
- composer dependency update strategy
- queue pause/resume support
- automatic database backup before migrations
- stricter rollback coverage for DB schema/data changes

## Remote API

For the update API, use:

- HTTPS only
- license validation
- authentication or signed requests
- expiring download URLs
- release channel support such as `stable`, `beta`, `enterprise`

---

# 8. Current Limitations in This Implementation

The current implementation works, but you should know these limitations:

- installer middleware alias exists, but installer protection is currently route-driven rather than globally enforced
- updater changes files directly and does not run `composer install`
- rollback restores files from backup ZIP, but does not automatically reverse database schema/data changes
- `update.json` fields beyond `description`, `changelog`, and `type` are not yet enforced for release policy decisions
- signed verification relies on a trusted public key being fetched or pinned on the client installation

---

# 9. Quick Start Checklist

## To Use a Separate External Update Server

Use this when you want one central server such as `https://updates.yourdomain.com` to host releases for all client installations.

### Server-side steps

- deploy a copy of this Laravel project, or a dedicated Laravel app containing the update API files, to your external server
- point the domain or subdomain to that Laravel app
- configure the server `.env` with its own database and storage
- run migrations on the update server so the `update_releases` table exists
- make sure `storage` and `bootstrap/cache` are writable
- set a strong release upload token so only your automation or trusted admins can publish releases

Example update-server `.env` values:

```env
APP_URL=https://updates.yourdomain.com
UPDATE_PRODUCT=ictasset
UPDATE_CHANNEL=stable
UPDATE_API_REQUIRE_LICENSE=false
UPDATE_API_ALLOWED_LICENSE_KEYS=
UPDATE_RELEASE_API_TOKEN=replace-with-a-long-random-token
UPDATE_DOWNLOAD_URL_EXPIRY=30
```

The external server exposes these endpoints:

- `POST /api/check`
- `GET /api/public-key`
- `GET /api/updates/download/{release}`
- `POST /api/updates/releases/upload`

### Client-side steps

Each installed client app should point to the external update server instead of itself.

Example client `.env` values:

```env
UPDATE_SERVER_URL=https://updates.yourdomain.com/api
UPDATE_LICENSE_KEY=
UPDATE_PRODUCT=ictasset
UPDATE_CHANNEL=stable
UPDATE_REQUIRE_SIGNED=true
UPDATE_PUBLIC_KEY_URL=https://updates.yourdomain.com/api/public-key
UPDATE_PUBLIC_KEY_FINGERPRINT=
```

After that:

- open `Admin -> System Updates`
- click `Check Now`
- the client will call the external server and receive the latest published release

### What to upload to the external server

You upload a ZIP package containing your updated application files.

Recommended ZIP structure:

```text
update-v1.1.0/
├── app/
├── config/
├── database/
│   └── migrations/
├── public/
├── resources/
├── routes/
└── update.json
```

Example `update.json`:

```json
{
  "version": "1.1.0",
  "type": "minor",
  "description": "Feature update with new reporting capabilities",
  "changelog": "- Added new asset reports\n- Fixed assignment bug\n- Improved performance",
  "min_php_version": "8.2",
  "requires_migration": true,
  "backup_before": true,
  "release_date": "2026-03-12"
}
```

### Manual upload to the external server with cURL

```bash
curl -X POST "https://updates.yourdomain.com/api/updates/releases/upload" \
  -H "Authorization: Bearer YOUR_UPDATE_RELEASE_API_TOKEN" \
  -F "release_file=@update-v1.1.0.zip" \
  -F "product=ictasset" \
  -F "version=1.1.0" \
  -F "channel=stable" \
  -F "type=minor" \
  -F "description=Feature update with new reporting capabilities" \
  -F "changelog=- Added new asset reports\n- Fixed assignment bug\n- Improved performance" \
  -F "min_php_version=8.2" \
  -F "publish=1"
```

### Windows PowerShell upload example

```powershell
$uri = "https://updates.yourdomain.com/api/updates/releases/upload"
$token = "YOUR_UPDATE_RELEASE_API_TOKEN"
$filePath = "C:\releases\update-v1.1.0.zip"

curl.exe -X POST $uri `
  -H "Authorization: Bearer $token" `
  -F "release_file=@$filePath" `
  -F "product=ictasset" `
  -F "version=1.1.0" `
  -F "channel=stable" `
  -F "type=minor" `
  -F "description=Feature update with new reporting capabilities" `
  -F "changelog=- Added new asset reports`n- Fixed assignment bug`n- Improved performance" `
  -F "min_php_version=8.2" `
  -F "publish=1"
```

### GitHub Actions upload example

```yaml
name: Publish Update Release

on:
  workflow_dispatch:

jobs:
  publish-release:
    runs-on: ubuntu-latest

    steps:
      - name: Checkout
        uses: actions/checkout@v4

      - name: Build release zip
        run: zip -r update-v1.1.0.zip app config database public resources routes update.json

      - name: Upload release to update server
        env:
          UPDATE_RELEASE_API_TOKEN: ${{ secrets.UPDATE_RELEASE_API_TOKEN }}
        run: |
          curl -X POST "https://updates.yourdomain.com/api/updates/releases/upload" \
            -H "Authorization: Bearer ${UPDATE_RELEASE_API_TOKEN}" \
            -F "release_file=@update-v1.1.0.zip" \
            -F "product=ictasset" \
            -F "version=1.1.0" \
            -F "channel=stable" \
            -F "type=minor" \
            -F "description=Feature update with new reporting capabilities" \
            -F "changelog=- Added new asset reports\n- Fixed assignment bug\n- Improved performance" \
            -F "min_php_version=8.2" \
            -F "publish=1"
```

### Expected API response

The external server responds with JSON containing the hosted release metadata.

```json
{
  "message": "Release uploaded successfully.",
  "release": {
    "id": 1,
    "product": "ictasset",
    "version": "1.1.0",
    "channel": "stable",
    "type": "minor",
    "description": "Feature update with new reporting capabilities",
    "checksum": "sha256-value",
    "signature": "base64-signature",
    "is_published": true,
    "download_url": "https://updates.yourdomain.com/api/updates/download/1?..."
  }
}
```

### Minimum code required on the external server

If you split the update server into a dedicated Laravel app, the minimum files to carry over are:

- `routes/api.php`
- `app/Http/Controllers/Api/UpdateApiController.php`
- `app/Models/UpdateRelease.php`
- `app/Services/UpdateSignatureService.php`
- `app/Services/UpdateService.php`
- `config/version.php`
- the `update_releases` migration

For a full dashboard-driven release server, also keep:

- `app/Http/Controllers/Admin/UpdateController.php`
- `resources/views/admin/updates/index.blade.php`
- admin authentication and authorization

## To Use Auto Installation

- deploy project files
- configure PHP 8.2+
- ensure writable folders
- visit `/install`
- enter database credentials
- run migrations
- create admin account
- log in

## To Use Updates by ZIP

- create update ZIP with app files and optional `update.json`
- include any new migration files in `database/migrations`
- go to `Admin -> System Updates`
- upload ZIP and provide the target version

## To Use Updates by Remote API

- set `.env`:

```env
UPDATE_SERVER_URL=https://updates.example.com/api
UPDATE_LICENSE_KEY=your-license-key
UPDATE_PRODUCT=ictasset
UPDATE_CHANNEL=stable
UPDATE_REQUIRE_SIGNED=true
UPDATE_PUBLIC_KEY_URL=https://updates.example.com/api/public-key
UPDATE_PUBLIC_KEY_FINGERPRINT=
```

- publish signed releases from `Admin -> System Updates`
- ensure the client trusts the server public key
- optionally sync the key on the client with:

```bash
php artisan update:sync-public-key
```

- use `Admin -> System Updates -> Check Now`

---

# 10. Important Files in This Project

## Installer Files

- `app/Http/Controllers/InstallerController.php`
- `app/Http/Middleware/InstallerMiddleware.php`
- `resources/views/installer/*`
- `routes/web.php`
- `bootstrap/app.php`

## Update Files

- `app/Services/UpdateService.php`
- `app/Http/Controllers/Admin/UpdateController.php`
- `app/Models/UpdateLog.php`
- `resources/views/admin/updates/index.blade.php`
- `config/version.php`
- `database/migrations/2026_03_12_180000_create_update_logs_table.php`

## Environment / Package Files

- `.env.example`
- `update-example.json`
- `storage/installed`

---

If you want, the next step I can do is add:

- a real sample **update server** inside this project or a separate Laravel app
- checksum/signature validation for update ZIP files
- a README link to this guide
- automatic installer enforcement middleware on all web routes
