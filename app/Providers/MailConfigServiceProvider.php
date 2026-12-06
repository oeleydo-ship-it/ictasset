<?php

namespace App\Providers;

use App\Services\MailConfigService;
use Illuminate\Support\ServiceProvider;

class MailConfigServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        try {
            MailConfigService::applyPlatformOrDefault();
        } catch (\Throwable $e) {
            // Silently fail if DB is not available (e.g. during migrations)
        }
    }
}
