<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        $plans = Plan::withCount('subscriptions')->orderBy('sort_order')->orderBy('id')->get();

        return view('superadmin.plans.index', compact('plans'));
    }

    public function create(): View
    {
        return view('superadmin.plans.form', ['plan' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $request->filled('slug') && $request->filled('name')) {
            $request->merge(['slug' => Str::slug($request->string('name')->toString())]);
        }

        $validated = $this->validated($request);
        $validated['slug'] = $validated['slug'] ?: Str::slug($validated['name']);
        $validated['features'] = $this->parseFeatures($request->input('features_text'));
        $validated['grace_period_days'] = (int) ($validated['grace_period_days'] ?? 7);
        if ($request->boolean('has_feature_flags_input') || $request->has('feature_flags')) {
            $validated['feature_flags'] = $this->parseFeatureFlags($request->input('feature_flags', []));
        }
        $validated['is_free'] = $request->boolean('is_free');
        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_featured'] = $request->boolean('is_featured');

        Plan::create($validated);

        return redirect()->route('superadmin.plans.index')->with('success', 'Plan created successfully.');
    }

    public function edit(Plan $plan): View
    {
        return view('superadmin.plans.form', compact('plan'));
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        if (! $request->filled('slug') && $request->filled('name')) {
            $request->merge(['slug' => Str::slug($request->string('name')->toString())]);
        }

        $validated = $this->validated($request, $plan);
        $validated['slug'] = $validated['slug'] ?: Str::slug($validated['name']);
        $validated['features'] = $this->parseFeatures($request->input('features_text'));
        $validated['grace_period_days'] = (int) ($validated['grace_period_days'] ?? $plan->grace_period_days ?? 7);
        if ($request->boolean('has_feature_flags_input') || $request->has('feature_flags')) {
            $validated['feature_flags'] = $this->parseFeatureFlags($request->input('feature_flags', []));
        }
        $validated['is_free'] = $request->boolean('is_free');
        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_featured'] = $request->boolean('is_featured');

        $plan->update($validated);

        return redirect()->route('superadmin.plans.index')->with('success', 'Plan updated successfully.');
    }

    public function destroy(Plan $plan): RedirectResponse
    {
        if ($plan->subscriptions()->exists()) {
            return back()->with('error', 'This plan has subscriptions and cannot be deleted.');
        }

        $plan->delete();

        return redirect()->route('superadmin.plans.index')->with('success', 'Plan deleted successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request, ?Plan $plan = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:plans,slug,'.($plan?->id ?? 'NULL')],
            'description' => ['nullable', 'string'],
            'price_monthly' => ['required', 'numeric', 'min:0'],
            'price_yearly' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'max:10'],
            'max_users' => ['nullable', 'integer', 'min:1'],
            'max_assets' => ['nullable', 'integer', 'min:1'],
            'max_employees' => ['nullable', 'integer', 'min:1'],
            'max_locations' => ['nullable', 'integer', 'min:1'],
            'max_licenses' => ['nullable', 'integer', 'min:1'],
            'max_accessories' => ['nullable', 'integer', 'min:1'],
            'max_consumables' => ['nullable', 'integer', 'min:1'],
            'max_components' => ['nullable', 'integer', 'min:1'],
            'max_storage_mb' => ['nullable', 'integer', 'min:1'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'grace_period_days' => ['nullable', 'integer', 'min:0', 'max:90'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);
    }

    /**
     * @return array<int, string>
     */
    protected function parseFeatures(?string $text): array
    {
        return collect(preg_split("/\r\n|\n|\r/", (string) $text) ?: [])
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $submitted
     * @return array<string, bool>
     */
    protected function parseFeatureFlags(array $submitted): array
    {
        return collect(array_keys(Plan::FEATURE_CATALOG))
            ->mapWithKeys(fn (string $key): array => [$key => (bool) ($submitted[$key] ?? false)])
            ->all();
    }
}
