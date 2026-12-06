<?php

namespace Database\Seeders;

use App\Models\EmailTemplate;
use App\Models\PaymentGateway;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\SaasPage;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Seeder;

class SaasSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'platform_name' => config('app.name', 'ICT Asset'),
            'platform_email' => 'hello@example.com',
            'support_email' => 'support@example.com',
            'currency' => 'USD',
            'timezone' => 'UTC',
            'footer_text' => 'Powered by ICT Asset',
            'deployment_mode' => 'single',
            'registration_enabled' => '0',
            'landing_enabled' => '0',
            'mail_driver' => 'log',
        ];

        foreach ($defaults as $key => $value) {
            PlatformSetting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }

        $allFeatureKeys = array_keys(Plan::FEATURE_CATALOG);

        $plans = [
            [
                'name' => 'Starter',
                'slug' => 'starter',
                'description' => 'For small IT teams getting started.',
                'price_monthly' => 0,
                'price_yearly' => 0,
                'is_free' => true,
                'is_featured' => false,
                'max_users' => 5,
                'max_assets' => 100,
                'max_employees' => 50,
                'max_locations' => 5,
                'max_licenses' => 10,
                'max_accessories' => 25,
                'max_consumables' => 25,
                'max_components' => 25,
                'max_storage_mb' => 250,
                'trial_days' => 14,
                'grace_period_days' => 7,
                'sort_order' => 1,
                'features' => ['Up to 5 users', '100 assets', 'Requests & maintenance', 'Email support'],
                'feature_flags' => collect($allFeatureKeys)->mapWithKeys(fn (string $key): array => [
                    $key => in_array($key, ['item_requests', 'maintenance', 'qr_scan'], true),
                ])->all(),
            ],
            [
                'name' => 'Professional',
                'slug' => 'professional',
                'description' => 'Growing organizations with full asset operations.',
                'price_monthly' => 49,
                'price_yearly' => 490,
                'is_free' => false,
                'is_featured' => true,
                'max_users' => 25,
                'max_assets' => 2000,
                'max_employees' => 500,
                'max_locations' => 50,
                'max_licenses' => 200,
                'max_accessories' => 500,
                'max_consumables' => 500,
                'max_components' => 500,
                'max_storage_mb' => 2048,
                'trial_days' => 14,
                'grace_period_days' => 7,
                'sort_order' => 2,
                'features' => ['25 users', '2,000 assets', 'SMTP + reports + imports', 'Priority support'],
                'feature_flags' => collect($allFeatureKeys)->mapWithKeys(fn (string $key): array => [
                    $key => $key !== 'audit_logs',
                ])->all(),
            ],
            [
                'name' => 'Enterprise',
                'slug' => 'enterprise',
                'description' => 'Unlimited scale with dedicated onboarding.',
                'price_monthly' => 149,
                'price_yearly' => 1490,
                'is_free' => false,
                'is_featured' => false,
                'max_users' => null,
                'max_assets' => null,
                'max_employees' => null,
                'max_locations' => null,
                'max_licenses' => null,
                'max_accessories' => null,
                'max_consumables' => null,
                'max_components' => null,
                'max_storage_mb' => null,
                'trial_days' => 30,
                'grace_period_days' => 14,
                'sort_order' => 3,
                'features' => ['Unlimited users', 'Unlimited assets', 'Audit logs & custom SMTP', 'Account manager'],
                'feature_flags' => collect($allFeatureKeys)->mapWithKeys(fn (string $key): array => [
                    $key => true,
                ])->all(),
            ],
        ];

        foreach ($plans as $plan) {
            Plan::query()->updateOrCreate(['slug' => $plan['slug']], $plan + ['currency' => 'USD', 'is_active' => true]);
        }

        $gateways = [
            ['name' => 'Stripe', 'slug' => 'stripe', 'sort_order' => 1, 'instructions' => 'Use Stripe Checkout in live mode after adding API keys.'],
            ['name' => 'PayPal', 'slug' => 'paypal', 'sort_order' => 2, 'instructions' => 'PayPal REST credentials for subscription billing.'],
            ['name' => 'Razorpay', 'slug' => 'razorpay', 'sort_order' => 3, 'instructions' => 'Razorpay key ID and secret for card payments.'],
            ['name' => 'Paystack', 'slug' => 'paystack', 'sort_order' => 4, 'instructions' => 'Paystack public and secret keys.'],
            ['name' => 'Offline / Bank transfer', 'slug' => 'offline', 'sort_order' => 5, 'instructions' => 'Customers pay manually. Mark invoices as paid in Superadmin.'],
        ];

        foreach ($gateways as $gateway) {
            PaymentGateway::query()->firstOrCreate(
                ['slug' => $gateway['slug']],
                $gateway + ['is_enabled' => $gateway['slug'] === 'offline', 'mode' => 'sandbox', 'credentials' => []]
            );
        }

        $templates = [
            ['name' => 'Welcome', 'slug' => 'welcome', 'subject' => 'Welcome to {workspace}', 'body' => "Hi {name},\n\nYour workspace {workspace} is ready."],
            ['name' => 'Invoice paid', 'slug' => 'invoice-paid', 'subject' => 'Payment received for {workspace}', 'body' => "Hi {name},\n\nWe received {amount} for plan {plan}."],
            ['name' => 'Trial ending', 'slug' => 'trial-ending', 'subject' => 'Your {workspace} trial is ending', 'body' => "Hi {name},\n\nYour trial for {workspace} is ending soon. Please choose a plan."],
        ];

        foreach ($templates as $template) {
            EmailTemplate::query()->firstOrCreate(['slug' => $template['slug']], $template + ['is_active' => true]);
        }

        SaasPage::ensureDefaultsExist();

        $workspace = Workspace::query()->first();
        if ($workspace) {
            $admin = User::query()->where('role', 'admin')->orderBy('id')->first();
            if ($admin) {
                $admin->update([
                    'is_platform_admin' => true,
                    'current_workspace_id' => $admin->current_workspace_id ?: $workspace->id,
                ]);
                $admin->workspaces()->syncWithoutDetaching([$workspace->id => ['role' => 'owner']]);
            }

            User::query()->whereNull('current_workspace_id')->update(['current_workspace_id' => $workspace->id]);
            foreach (User::query()->whereDoesntHave('workspaces')->get() as $user) {
                $user->workspaces()->attach($workspace->id, ['role' => $user->role === 'admin' ? 'owner' : 'member']);
            }
        }
    }
}
