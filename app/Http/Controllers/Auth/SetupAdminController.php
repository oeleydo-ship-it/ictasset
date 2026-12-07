<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Services\InstallationStatusService;
use Database\Seeders\RbacSeeder;
use Database\Seeders\SaasSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SetupAdminController extends Controller
{
    public function __construct(protected InstallationStatusService $installationStatus) {}

    public function show(): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();
            $targetRoute = (PlatformSetting::isSaas() && $user->isPlatformAdmin())
                ? 'superadmin.dashboard'
                : 'dashboard';

            return redirect()->route($targetRoute);
        }

        if (! $this->installationStatus->needsInitialAdminSetup()) {
            return redirect()->route('login');
        }

        return view('auth.setup-admin');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $this->installationStatus->needsInitialAdminSetup()) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'workspace_name' => 'nullable|string|max:255',
            'deployment_mode' => 'nullable|in:single,saas',
            'registration_enabled' => 'nullable|boolean',
            'landing_enabled' => 'nullable|boolean',
        ]);

        if (Schema::hasTable('roles') && ! Role::query()->exists()) {
            Artisan::call('db:seed', [
                '--class' => RbacSeeder::class,
                '--force' => true,
            ]);
        }

        if (
            (Schema::hasTable('plans') && ! Plan::query()->exists())
            || (Schema::hasTable('platform_settings') && ! PlatformSetting::query()->exists())
        ) {
            Artisan::call('db:seed', [
                '--class' => SaasSeeder::class,
                '--force' => true,
            ]);
        }

        $deploymentMode = $validated['deployment_mode'] ?? 'single';
        $workspaceName = trim((string) ($validated['workspace_name'] ?? '')) ?: 'Default Workspace';

        $user = DB::transaction(function () use ($request, $validated, $deploymentMode, $workspaceName): ?User {
            if (User::query()->lockForUpdate()->exists()) {
                return null;
            }

            $user = new User([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => 'admin',
                'status' => 'active',
                'is_active' => true,
            ]);
            $user->forceFill([
                'is_platform_admin' => true,
                'email_verified_at' => now(),
            ])->save();

            $workspace = Workspace::query()->first();
            if (! $workspace) {
                $baseSlug = Str::slug($workspaceName);
                $slug = ($baseSlug === '' || $baseSlug === 'default-workspace')
                    ? 'default'
                    : $baseSlug.'-'.Str::lower(Str::random(4));

                $workspace = Workspace::create([
                    'name' => $workspaceName,
                    'company_name' => $workspaceName,
                    'slug' => $slug,
                    'email' => $user->email,
                    'owner_id' => $user->id,
                    'status' => 'active',
                ]);
            } else {
                $workspace->update([
                    'owner_id' => $user->id,
                    'name' => $workspaceName,
                    'company_name' => $workspaceName,
                ]);
            }

            $user->workspaces()->syncWithoutDetaching([$workspace->id => ['role' => 'owner']]);
            $user->update(['current_workspace_id' => $workspace->id]);

            PlatformSetting::set('deployment_mode', $deploymentMode);
            if ($deploymentMode === 'saas') {
                PlatformSetting::set('registration_enabled', $request->boolean('registration_enabled') ? '1' : '0');
                PlatformSetting::set('landing_enabled', $request->boolean('landing_enabled') ? '1' : '0');

                if (! $workspace->currentSubscription()) {
                    $defaultPlan = Plan::where('slug', 'enterprise')->first()
                        ?? Plan::where('is_active', true)->orderByDesc('price_monthly')->first();
                    if ($defaultPlan) {
                        Subscription::create([
                            'workspace_id' => $workspace->id,
                            'plan_id' => $defaultPlan->id,
                            'status' => 'active',
                            'billing_cycle' => 'yearly',
                            'starts_at' => now(),
                            'ends_at' => now()->addYear(),
                            'gateway' => 'manual',
                        ]);
                    }
                }
            } else {
                PlatformSetting::set('registration_enabled', '0');
                PlatformSetting::set('landing_enabled', '0');
            }

            PlatformSetting::set('platform_name', config('app.name', 'ICT Asset'));
            PlatformSetting::set('platform_email', $user->email);

            $superAdminRole = Role::where('slug', 'super-admin')->first();
            if ($superAdminRole) {
                $user->roles()->syncWithoutDetaching([$superAdminRole->id]);
            }

            return $user;
        });

        if ($user === null) {
            return redirect()->route('login');
        }

        Auth::login($user);
        $request->session()->regenerate();

        $targetRoute = $deploymentMode === 'saas' ? 'superadmin.dashboard' : 'dashboard';

        return redirect()->route($targetRoute)->with('success', 'Administrator account created. Welcome!');
    }
}
