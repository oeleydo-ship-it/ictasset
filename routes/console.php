<?php

use App\Services\InventoryAlertService;
use App\Services\LicenseNotificationService;
use App\Services\LicenseStatusService;
use App\Services\SaasLifecycleService;
use App\Services\UpdateSignatureService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('update:sync-public-key {url?}', function (UpdateSignatureService $signatureService, ?string $url = null) {
    $fingerprint = $signatureService->fetchTrustedPublicKeyFromServer($url);

    $this->info('Trusted update public key synced successfully.');
    $this->line('Fingerprint: '.$fingerprint);
})->purpose('Fetch and store the trusted public key from the remote update server');

Artisan::command('licenses:recalculate-statuses', function (LicenseStatusService $licenseStatusService) {
    $count = $licenseStatusService->recalculateAll();

    $this->info("Recalculated software license statuses for {$count} license(s).");
})->purpose('Recalculate software license and license key statuses');

Artisan::command('licenses:send-expiry-alerts', function (LicenseNotificationService $licenseNotificationService) {
    $stats = $licenseNotificationService->sendExpiryAlerts();
    $total = ($stats['key_alerts'] ?? 0) + ($stats['contract_alerts'] ?? 0) + ($stats['renewal_alerts'] ?? 0);

    $this->info("Sent {$total} software license alert(s).");
    $this->line('Key alerts: '.($stats['key_alerts'] ?? 0));
    $this->line('Contract alerts: '.($stats['contract_alerts'] ?? 0));
    $this->line('Renewal alerts: '.($stats['renewal_alerts'] ?? 0));
})->purpose('Send software license expiry and renewal alerts');

Artisan::command('inventory:send-alerts', function (InventoryAlertService $inventoryAlertService) {
    $stats = $inventoryAlertService->sendAlerts();
    $total = ($stats['warranty_alerts'] ?? 0) + ($stats['low_stock_alerts'] ?? 0);

    $this->info("Sent {$total} inventory alert(s).");
    $this->line('Warranty alerts: '.($stats['warranty_alerts'] ?? 0));
    $this->line('Low stock alerts: '.($stats['low_stock_alerts'] ?? 0));
})->purpose('Send asset warranty expiry and low-stock inventory alerts');

Artisan::command('saas:sync-subscriptions', function (SaasLifecycleService $saasLifecycleService) {
    $stats = $saasLifecycleService->syncSubscriptions();

    $this->info('SaaS subscription sync complete.');
    $this->line('Expired trials: '.($stats['expired_trials'] ?? 0));
    $this->line('Moved to past_due: '.($stats['past_due'] ?? 0));
    $this->line('Expired paid subscriptions: '.($stats['expired_subscriptions'] ?? 0));
    $this->line('Trial reminders sent: '.($stats['reminders_sent'] ?? 0));
})->purpose('Sync workspace trial/subscription statuses and send trial ending alerts');

Schedule::command('licenses:recalculate-statuses')->hourly();
Schedule::command('licenses:send-expiry-alerts')->dailyAt('08:00');
Schedule::command('inventory:send-alerts')->dailyAt('08:30');
Schedule::command('saas:sync-subscriptions')->hourly();
