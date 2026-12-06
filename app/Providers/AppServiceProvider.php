<?php

namespace App\Providers;

use App\Models\ContactMessage;
use App\Models\ItemRequest;
use App\Models\Notification;
use App\Models\PlatformSetting;
use App\Models\SaasPage;
use App\Models\User;
use App\Services\HostingEnvironmentService;
use App\Services\InstallationStatusService;
use App\Support\WorkspaceContext;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (! $this->app->runningInConsole() && (new InstallationStatusService(new HostingEnvironmentService))->shouldRunInstaller(checkDatabase: false)) {
            config([
                'session.driver' => 'file',
                'cache.default' => 'file',
            ]);

            if (! config('app.key')) {
                $keyFile = storage_path('framework/install.key');
                File::ensureDirectoryExists(dirname($keyFile));
                if (! File::exists($keyFile)) {
                    File::put($keyFile, 'base64:'.base64_encode(random_bytes(32)));
                }
                config(['app.key' => trim((string) File::get($keyFile))]);
            }
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.force_https')) {
            URL::forceScheme('https');
        }
        Route::bind('user', function (string $value): User {
            $query = User::query();

            if ($workspaceId = WorkspaceContext::id()) {
                $query->forWorkspace($workspaceId);
            }

            return $query->whereKey($value)->firstOrFail();
        });

        View::composer('layouts.partials.navbar', function ($view): void {
            $user = auth()->user();
            if (! $user) {
                $view->with([
                    'navbarUnreadCount' => 0,
                    'navbarRecentNotifications' => collect(),
                ]);

                return;
            }

            $view->with([
                'navbarUnreadCount' => Notification::where('user_id', $user->id)->whereNull('read_at')->count(),
                'navbarRecentNotifications' => Notification::where('user_id', $user->id)->latest()->take(8)->get(),
            ]);
        });

        View::composer('layouts.partials.sidebar', function ($view): void {
            $user = auth()->user();
            $pendingCount = ($user && WorkspaceContext::id() && $user->hasPermission('requests.view_all'))
                ? ItemRequest::pending()->count()
                : 0;

            $view->with('sidebarPendingRequestsCount', $pendingCount);
        });

        View::composer(['layouts.saas', 'saas.*'], function ($view): void {
            $terms = SaasPage::forSlug('terms');
            $isPlatformAdmin = auth()->check() && auth()->user()->isPlatformAdmin();

            $view->with([
                'platformName' => PlatformSetting::get('platform_name', config('app.name', 'ICT Asset')),
                'platformLogo' => PlatformSetting::get('platform_logo'),
                'footerText' => PlatformSetting::get('footer_text'),
                'supportEmail' => PlatformSetting::get('support_email'),
                'platformEmail' => PlatformSetting::get('platform_email'),
                'registrationEnabled' => PlatformSetting::registrationEnabled(),
                'footerPolicies' => SaasPage::publishedPolicies(),
                'termsPublished' => (bool) ($terms && ($terms->is_published || $isPlatformAdmin)),
            ]);
        });

        View::composer('layouts.partials.superadmin-sidebar', function ($view): void {
            $newMessagesCount = Schema::hasTable('contact_messages')
                ? ContactMessage::query()->where('status', 'new')->count()
                : 0;

            $view->with('superadminNewMessagesCount', $newMessagesCount);
        });
    }
}
