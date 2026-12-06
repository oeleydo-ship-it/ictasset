<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function showRegistrationForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        if (! PlatformSetting::registrationEnabled()) {
            return redirect()->route('login')->with('error', 'New workspace registration is currently disabled.');
        }

        $plans = Plan::where('is_active', true)->orderBy('sort_order')->get();

        return view('auth.register', compact('plans'));
    }

    public function register(Request $request): RedirectResponse
    {
        if (! PlatformSetting::registrationEnabled()) {
            return redirect()->route('login')->with('error', 'New workspace registration is currently disabled.');
        }

        $validated = $request->validate([
            'workspace_name' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'plan_id' => ['nullable', Rule::exists('plans', 'id')->where('is_active', true)],
        ]);

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => 'admin',
                'status' => 'active',
                'is_active' => true,
            ]);

            $plan = ! empty($validated['plan_id'])
                ? Plan::where('is_active', true)->find($validated['plan_id'])
                : Plan::where('is_free', true)->where('is_active', true)->first();

            $trialDays = $plan?->trial_days ?? 14;

            $workspace = Workspace::create([
                'name' => $validated['workspace_name'],
                'company_name' => $validated['workspace_name'],
                'email' => $validated['email'],
                'owner_id' => $user->id,
                'status' => $plan && $plan->is_free ? 'active' : 'trial',
                'trial_ends_at' => $trialDays > 0 ? now()->addDays($trialDays) : null,
            ]);

            $user->workspaces()->attach($workspace->id, ['role' => 'owner']);
            $user->update(['current_workspace_id' => $workspace->id]);

            $adminRole = Role::where('slug', 'admin')->first();
            if ($adminRole) {
                $user->roles()->syncWithoutDetaching([$adminRole->id]);
            }

            if ($plan) {
                Subscription::create([
                    'workspace_id' => $workspace->id,
                    'plan_id' => $plan->id,
                    'status' => $plan->is_free ? 'active' : 'trialing',
                    'billing_cycle' => 'monthly',
                    'starts_at' => now(),
                    'trial_ends_at' => $trialDays > 0 ? now()->addDays($trialDays) : null,
                    'ends_at' => now()->addMonth(),
                ]);
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Workspace created. Welcome aboard!');
    }
}
