<?php

namespace App\Services;

use App\Models\PlatformSetting;
use App\Models\Setting;
use App\Support\WorkspaceContext;
use Illuminate\Support\Facades\Schema;

class MailConfigService
{
    public static function applyPlatformOrDefault(): void
    {
        if (Schema::hasTable('platform_settings')) {
            $driver = PlatformSetting::get('mail_driver');
            if ($driver) {
                self::applyFromGetter(
                    (string) $driver,
                    fn (string $key, mixed $default = null) => PlatformSetting::get($key, $default)
                );

                return;
            }
        }

        if (Schema::hasTable('settings') && WorkspaceContext::id()) {
            $driver = Setting::get('mail_driver');
            if ($driver) {
                self::applyFromGetter(
                    (string) $driver,
                    fn (string $key, mixed $default = null) => Setting::get($key, $default)
                );
            }
        }
    }

    public static function applyForWorkspace(): bool
    {
        if (! Schema::hasTable('settings') || ! WorkspaceContext::id()) {
            return false;
        }

        $driver = Setting::get('mail_driver');
        if (! $driver) {
            return false;
        }

        self::applyFromGetter(
            (string) $driver,
            fn (string $key, mixed $default = null) => Setting::get($key, $default)
        );

        return true;
    }

    /**
     * @param  callable(string, mixed): mixed  $get
     */
    private static function applyFromGetter(string $mailDriver, callable $get): void
    {
        $fromAddress = $get('mail_from_address', config('mail.from.address'));
        $fromName = $get('mail_from_name', config('mail.from.name'));

        config([
            'mail.from.address' => $fromAddress ?: config('mail.from.address'),
            'mail.from.name' => $fromName ?: config('mail.from.name'),
        ]);

        switch ($mailDriver) {
            case 'smtp':
            case 'microsoft365':
                $password = $get('mail_password');
                config([
                    'mail.default' => 'smtp',
                    'mail.mailers.smtp.host' => $get('mail_host', '127.0.0.1'),
                    'mail.mailers.smtp.port' => (int) $get('mail_port', 587),
                    'mail.mailers.smtp.username' => $get('mail_username', ''),
                    'mail.mailers.smtp.password' => $password ? self::decryptIfNeeded((string) $password) : '',
                    'mail.mailers.smtp.encryption' => $get('mail_encryption', 'tls'),
                ]);
                break;

            case 'resend':
                $apiKey = $get('mail_resend_api_key');
                config([
                    'mail.default' => 'resend',
                    'resend.api_key' => $apiKey ? self::decryptIfNeeded((string) $apiKey) : '',
                ]);
                break;

            case 'log':
                config(['mail.default' => 'log']);
                break;
        }
    }

    private static function decryptIfNeeded(string $value): string
    {
        try {
            return decrypt($value);
        } catch (\Throwable $e) {
            return $value;
        }
    }
}
