<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Services\WorkspaceFeatureService;
use App\Services\WorkspaceQuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WorkspaceController extends Controller
{
    public function index(Request $request): View
    {
        $query = Workspace::with(['owner', 'subscriptions.plan'])->withCount('users');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $workspaces = $query->latest()->paginate(20)->withQueryString();

        $summary = [
            'total' => Workspace::count(),
            'active' => Workspace::where('status', 'active')->count(),
            'trial' => Workspace::where('status', 'trial')->count(),
            'suspended' => Workspace::where('status', 'suspended')->count(),
        ];

        return view('superadmin.workspaces.index', compact('workspaces', 'summary'));
    }

    public function create(): View
    {
        $plans = Plan::where('is_active', true)->orderBy('sort_order')->get();

        return view('superadmin.workspaces.create', compact('plans'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'status' => ['required', 'in:trial,active,suspended,cancelled'],
            'plan_id' => ['nullable', 'exists:plans,id'],
            'trial_ends_at' => ['nullable', 'date'],
            'max_users' => ['nullable', 'integer', 'min:1'],
            'max_assets' => ['nullable', 'integer', 'min:1'],
            'max_employees' => ['nullable', 'integer', 'min:1'],
            'max_locations' => ['nullable', 'integer', 'min:1'],
            'max_licenses' => ['nullable', 'integer', 'min:1'],
            'max_accessories' => ['nullable', 'integer', 'min:1'],
            'max_consumables' => ['nullable', 'integer', 'min:1'],
            'max_components' => ['nullable', 'integer', 'min:1'],
            'max_storage_mb' => ['nullable', 'integer', 'min:1'],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'owner_password' => ['required', 'string', 'min:8'],
        ]);

        $workspace = DB::transaction(function () use ($validated, $request) {
            $owner = User::create([
                'name' => $validated['owner_name'],
                'email' => $validated['owner_email'],
                'password' => $validated['owner_password'],
                'role' => 'admin',
                'status' => 'active',
                'is_active' => true,
            ]);

            $plan = ! empty($validated['plan_id']) ? Plan::find($validated['plan_id']) : null;
            $trialDays = $plan ? (int) $plan->trial_days : 14;
            $trialEndsAt = $validated['status'] === 'trial'
                ? ($validated['trial_ends_at'] ?? ($trialDays > 0 ? now()->addDays($trialDays) : null))
                : ($validated['trial_ends_at'] ?? null);

            $workspace = Workspace::create([
                'name' => $validated['name'],
                'company_name' => $validated['company_name'] ?? $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'status' => $validated['status'],
                'owner_id' => $owner->id,
                'trial_ends_at' => $trialEndsAt,
                'max_users' => $validated['max_users'] ?? null,
                'max_assets' => $validated['max_assets'] ?? null,
                'max_employees' => $validated['max_employees'] ?? null,
                'max_locations' => $validated['max_locations'] ?? null,
                'max_licenses' => $validated['max_licenses'] ?? null,
                'max_accessories' => $validated['max_accessories'] ?? null,
                'max_consumables' => $validated['max_consumables'] ?? null,
                'max_components' => $validated['max_components'] ?? null,
                'max_storage_mb' => $validated['max_storage_mb'] ?? null,
                'feature_overrides' => $this->parseFeatureOverrides($request),
            ]);

            $owner->workspaces()->attach($workspace->id, ['role' => 'owner']);
            $owner->update(['current_workspace_id' => $workspace->id]);

            $adminRole = Role::where('slug', 'admin')->first();
            if ($adminRole) {
                $owner->roles()->syncWithoutDetaching([$adminRole->id]);
            }

            if ($plan) {
                Subscription::create([
                    'workspace_id' => $workspace->id,
                    'plan_id' => $plan->id,
                    'status' => $validated['status'] === 'trial' ? 'trialing' : 'active',
                    'billing_cycle' => 'monthly',
                    'starts_at' => now(),
                    'trial_ends_at' => $plan->trial_days > 0 ? now()->addDays((int) $plan->trial_days) : null,
                    'ends_at' => now()->addMonth(),
                ]);
            }

            return $workspace;
        });

        return redirect()->route('superadmin.workspaces.show', $workspace)
            ->with('success', 'Workspace created successfully.');
    }

    public function show(
        Workspace $workspace,
        WorkspaceQuotaService $quotaService,
        WorkspaceFeatureService $featureService
    ): View {
        $workspace->load(['owner', 'users', 'subscriptions.plan', 'invoices.plan']);
        $usage = $quotaService->usage($workspace);
        $features = $featureService->allFor($workspace);

        return view('superadmin.workspaces.show', compact('workspace', 'usage', 'features'));
    }

    public function edit(Workspace $workspace): View
    {
        $plans = Plan::where('is_active', true)->orderBy('sort_order')->get();

        return view('superadmin.workspaces.edit', compact('workspace', 'plans'));
    }

    public function update(Request $request, Workspace $workspace): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'status' => ['required', 'in:trial,active,suspended,cancelled'],
            'trial_ends_at' => ['nullable', 'date'],
            'max_users' => ['nullable', 'integer', 'min:1'],
            'max_assets' => ['nullable', 'integer', 'min:1'],
            'max_employees' => ['nullable', 'integer', 'min:1'],
            'max_locations' => ['nullable', 'integer', 'min:1'],
            'max_licenses' => ['nullable', 'integer', 'min:1'],
            'max_accessories' => ['nullable', 'integer', 'min:1'],
            'max_consumables' => ['nullable', 'integer', 'min:1'],
            'max_components' => ['nullable', 'integer', 'min:1'],
            'max_storage_mb' => ['nullable', 'integer', 'min:1'],
            'domain' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:100'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string'],
            'plan_id' => ['nullable', 'exists:plans,id'],
        ]);

        $attributes = collect($validated)->except('plan_id')->all();
        if ($request->boolean('has_feature_overrides_input') || $request->has('feature_overrides')) {
            $attributes['feature_overrides'] = $this->parseFeatureOverrides($request);
        }

        DB::transaction(function () use ($workspace, $validated, $attributes): void {
            $workspace->update($attributes);

            if (! empty($validated['plan_id'])) {
                $plan = Plan::find($validated['plan_id']);
                $current = $workspace->currentSubscription();
                if ($plan && (! $current || (int) $current->plan_id !== (int) $plan->id)) {
                    Subscription::query()
                        ->where('workspace_id', $workspace->id)
                        ->whereIn('status', ['trialing', 'active', 'past_due'])
                        ->update(['status' => 'cancelled', 'cancelled_at' => now()]);

                    Subscription::create([
                        'workspace_id' => $workspace->id,
                        'plan_id' => $plan->id,
                        'status' => $workspace->status === 'trial' ? 'trialing' : 'active',
                        'billing_cycle' => 'monthly',
                        'starts_at' => now(),
                        'trial_ends_at' => $plan->trial_days > 0 ? now()->addDays((int) $plan->trial_days) : null,
                        'ends_at' => now()->addMonth(),
                        'gateway' => 'manual',
                    ]);
                }
            }
        });

        return redirect()->route('superadmin.workspaces.show', $workspace)
            ->with('success', 'Workspace updated successfully.');
    }

    public function destroy(Workspace $workspace): RedirectResponse
    {
        $workspace->delete();

        return redirect()->route('superadmin.workspaces.index')
            ->with('success', 'Workspace archived successfully.');
    }

    public function changeStatus(Request $request, Workspace $workspace): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:trial,active,suspended,cancelled'],
        ]);

        $workspace->update(['status' => $validated['status']]);

        return back()->with('success', 'Workspace status updated.');
    }

    public function impersonate(Request $request, Workspace $workspace): RedirectResponse
    {
        $owner = $workspace->owner;
        if (! $owner || ! $owner->is_active || in_array($owner->status, ['inactive', 'suspended'], true)) {
            $owner = $workspace->users()
                ->where('is_active', true)
                ->whereNotIn('status', ['inactive', 'suspended'])
                ->orderByPivot('id')
                ->first();
        }

        if (! $owner) {
            return back()->with('error', 'This workspace has no active users to impersonate.');
        }

        $impersonatorId = auth()->id();

        if ($owner->id === $impersonatorId) {
            $owner->forceFill(['current_workspace_id' => $workspace->id])->save();
            $request->session()->put('impersonator_id', $impersonatorId);
            $request->session()->put('impersonating_workspace_id', $workspace->id);

            return redirect()->route('dashboard')
                ->with('success', 'Viewing '.$workspace->name.'.');
        }

        AuditLog::create([
            'workspace_id' => $workspace->id,
            'user_id' => $impersonatorId,
            'action' => 'impersonation_started',
            'model_type' => Workspace::class,
            'model_id' => $workspace->id,
            'description' => "Superadmin started impersonating {$owner->name} in {$workspace->name}",
            'ip_address' => $request->ip(),
        ]);

        $owner->forceFill(['current_workspace_id' => $workspace->id])->save();

        auth()->login($owner);
        $request->session()->regenerate();
        $request->session()->put('impersonator_id', $impersonatorId);
        $request->session()->put('impersonating_workspace_id', $workspace->id);

        return redirect()->route('dashboard')
            ->with('success', 'You are viewing '.$workspace->name.' as '.$owner->name.'.');
    }

    /**
     * @return array<string, bool>|null
     */
    protected function parseFeatureOverrides(Request $request): ?array
    {
        $raw = $request->input('feature_overrides', []);
        if (! is_array($raw) || $raw === []) {
            return null;
        }

        $overrides = [];
        foreach (array_keys(Plan::FEATURE_CATALOG) as $key) {
            if (! array_key_exists($key, $raw)) {
                continue;
            }
            $val = $raw[$key];
            if ($val === '1' || $val === 1 || $val === true) {
                $overrides[$key] = true;
            } elseif ($val === '0' || $val === 0 || $val === false) {
                $overrides[$key] = false;
            }
        }

        return $overrides !== [] ? $overrides : null;
    }
}
