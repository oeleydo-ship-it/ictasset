<?php

namespace App\Providers;

use App\Models\PlatformSetting;
use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class MailConfigServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        try {
            $this->applyMailConfig();
        } catch (\Exception $e) {
            // Silently fail if DB is not available (e.g. during migrations)
        }
    }

    protected function applyMailConfig(): void
    {
        $mailDriver = null;
        $source = 'tenant';

        if (Schema::hasTable('platform_settings')) {
            $mailDriver = PlatformSetting::get('mail_driver');
            if ($mailDriver) {
                $source = 'platform';
            }
        }

        if (! $mailDriver && Schema::hasTable('settings')) {
            $mailDriver = Setting::get('mail_driver');
        }

        if (! $mailDriver) {
            return;
        }

        $get = function (string $key, mixed $default = null) use ($source) {
            if ($source === 'platform') {
                return PlatformSetting::get($key, $default);
            }

            return Setting::get($key, $default);
        };

        $fromAddress = $get('mail_from_address', config('mail.from.address'));
        $fromName = $get('mail_from_name', config('mail.from.name'));

        config(['mail.from.address' => $fromAddress]);
        config(['mail.from.name' => $fromName]);

        switch ($mailDriver) {
            case 'smtp':
            case 'microsoft365':
                $password = $get('mail_password');
                config([
                    'mail.default' => 'smtp',
                    'mail.mailers.smtp.host' => $get('mail_host', '127.0.0.1'),
                    'mail.mailers.smtp.port' => (int) $get('mail_port', 587),
                    'mail.mailers.smtp.username' => $get('mail_username', ''),
                    'mail.mailers.smtp.password' => $password ? $this->decryptIfNeeded($password) : '',
                    'mail.mailers.smtp.encryption' => $get('mail_encryption', 'tls'),
                ]);
                break;

            case 'resend':
                $apiKey = $get('mail_resend_api_key');
                config([
                    'mail.default' => 'resend',
                    'resend.api_key' => $apiKey ? $this->decryptIfNeeded($apiKey) : '',
                ]);
                break;

            case 'log':
                config(['mail.default' => 'log']);
                break;
        }
    }

    protected function decryptIfNeeded(string $value): string
    {
        try {
            return decrypt($value);
        } catch (\Throwable $e) {
            return $value;
        }
    }
}
