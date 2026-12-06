<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(): View
    {
        $coupons = Coupon::latest()->paginate(20);

        return view('superadmin.coupons.index', compact('coupons'));
    }

    public function create(): View
    {
        $plans = Plan::orderBy('sort_order')->get();

        return view('superadmin.coupons.form', ['coupon' => null, 'plans' => $plans]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);
        $validated['code'] = strtoupper($validated['code'] ?: Str::upper(Str::random(8)));
        $validated['is_active'] = $request->boolean('is_active', true);

        Coupon::create($validated);

        return redirect()->route('superadmin.coupons.index')->with('success', 'Coupon created successfully.');
    }

    public function edit(Coupon $coupon): View
    {
        $plans = Plan::orderBy('sort_order')->get();

        return view('superadmin.coupons.form', compact('coupon', 'plans'));
    }

    public function update(Request $request, Coupon $coupon): RedirectResponse
    {
        $validated = $this->validated($request, $coupon);
        $validated['code'] = strtoupper($validated['code']);
        $validated['is_active'] = $request->boolean('is_active');

        $coupon->update($validated);

        return redirect()->route('superadmin.coupons.index')->with('success', 'Coupon updated successfully.');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return redirect()->route('superadmin.coupons.index')->with('success', 'Coupon deleted successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request, ?Coupon $coupon = null): array
    {
        $maxPercent = $request->input('type') === 'percent' ? ['max:100'] : [];

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                $coupon ? 'required' : 'nullable',
                'string',
                'max:50',
                'unique:coupons,code'.($coupon ? ','.$coupon->id : ''),
            ],
            'type' => ['required', 'in:percent,fixed'],
            'value' => array_merge(['required', 'numeric', 'min:0'], $maxPercent),
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'max_uses_per_workspace' => ['nullable', 'integer', 'min:1'],
            'min_amount' => ['nullable', 'numeric', 'min:0'],
            'applicable_plan_ids' => ['nullable', 'array'],
            'applicable_plan_ids.*' => ['integer', 'exists:plans,id'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
        ]);
    }
}
