<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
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
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'owner_password' => ['required', 'string', 'min:8'],
        ]);

        $workspace = DB::transaction(function () use ($validated) {
            $owner = User::create([
                'name' => $validated['owner_name'],
                'email' => $validated['owner_email'],
                'password' => $validated['owner_password'],
                'role' => 'admin',
                'status' => 'active',
                'is_active' => true,
            ]);

            $workspace = Workspace::create([
                'name' => $validated['name'],
                'company_name' => $validated['company_name'] ?? $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'status' => $validated['status'],
                'owner_id' => $owner->id,
                'trial_ends_at' => $validated['status'] === 'trial' ? now()->addDays(14) : null,
            ]);

            $owner->workspaces()->attach($workspace->id, ['role' => 'owner']);
            $owner->update(['current_workspace_id' => $workspace->id]);

            $adminRole = Role::where('slug', 'admin')->first();
            if ($adminRole) {
                $owner->roles()->syncWithoutDetaching([$adminRole->id]);
            }

            if (! empty($validated['plan_id'])) {
                $plan = Plan::find($validated['plan_id']);
                Subscription::create([
                    'workspace_id' => $workspace->id,
                    'plan_id' => $plan->id,
                    'status' => $validated['status'] === 'trial' ? 'trialing' : 'active',
                    'billing_cycle' => 'monthly',
                    'starts_at' => now(),
                    'trial_ends_at' => $plan->trial_days ? now()->addDays($plan->trial_days) : null,
                    'ends_at' => now()->addMonth(),
                ]);
            }

            return $workspace;
        });

        return redirect()->route('superadmin.workspaces.show', $workspace)
            ->with('success', 'Workspace created successfully.');
    }

    public function show(Workspace $workspace): View
    {
        $workspace->load(['owner', 'users', 'subscriptions.plan', 'invoices']);

        return view('superadmin.workspaces.show', compact('workspace'));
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
            'domain' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:100'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string'],
        ]);

        $workspace->update($validated);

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
        $owner = $workspace->owner
            ?: $workspace->users()->orderByPivot('id')->first();

        if (! $owner) {
            return back()->with('error', 'This workspace has no users to impersonate.');
        }

        if ($owner->id === auth()->id() && $owner->current_workspace_id === $workspace->id) {
            return redirect()->route('dashboard')
                ->with('success', 'You are already using this workspace.');
        }

        $impersonatorId = auth()->id();

        $owner->forceFill(['current_workspace_id' => $workspace->id])->save();

        auth()->login($owner);
        $request->session()->regenerate();
        $request->session()->put('impersonator_id', $impersonatorId);
        $request->session()->put('impersonating_workspace_id', $workspace->id);

        return redirect()->route('dashboard')
            ->with('success', 'You are viewing '.$workspace->name.' as '.$owner->name.'.');
    }
}
